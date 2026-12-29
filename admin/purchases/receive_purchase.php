
<?php
session_start();

require_once __DIR__ . "/../../config/db.php";

// Admin access
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

// Allow only POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: view_purchases.php");
    exit;
}

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if (!$id) {
    die("Invalid purchase ID.");
}

try {

    $conn->beginTransaction();

    // Get purchase and lock its row
    $purchase_sql = "SELECT id, status
                     FROM purchases
                     WHERE id = :id
                     FOR UPDATE";

    $purchase_stmt = $conn->prepare($purchase_sql);
    $purchase_stmt->execute([":id" => $id]);

    $purchase = $purchase_stmt->fetch(PDO::FETCH_ASSOC);

    if (!$purchase) {
        throw new Exception("Purchase not found.");
    }

    // Prevent receiving the same purchase twice
    if ($purchase["status"] !== "draft") {
        throw new Exception("This purchase has already been processed.");
    }

    // Get purchased products
    $item_sql = "SELECT product_id, quantity
                 FROM purchase_items
                 WHERE purchase_id = :purchase_id";

    $item_stmt = $conn->prepare($item_sql);
    $item_stmt->execute([":purchase_id" => $id]);

    $items = $item_stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($items)) {
        throw new Exception("This purchase has no products.");
    }

    foreach ($items as $item) {

        // Increase product stock
        $update_sql = "UPDATE products
                       SET stock_quantity = stock_quantity + :quantity
                       WHERE id = :product_id";

        $update_stmt = $conn->prepare($update_sql);

        $update_stmt->execute([
            ":quantity" => $item["quantity"],
            ":product_id" => $item["product_id"]
        ]);

        if ($update_stmt->rowCount() !== 1) {
            throw new Exception("Product not found.");
        }

        // Record stock movement
        $movement_sql = "INSERT INTO stock_movements
            (product_id, movement_type, reference_type,
             reference_id, quantity_change, note, created_by)
            VALUES
            (:product_id, 'purchase', 'purchase',
             :reference_id, :quantity_change, :note, :created_by)";

        $movement_stmt = $conn->prepare($movement_sql);

        $movement_stmt->execute([
            ":product_id" => $item["product_id"],
            ":reference_id" => $id,
            ":quantity_change" => $item["quantity"],
            ":note" => "Stock received from purchase",
            ":created_by" => $_SESSION["user_id"]
        ]);
    }

    // Change purchase status
    $status_sql = "UPDATE purchases
                   SET status = 'received'
                   WHERE id = :id AND status = 'draft'";

    $status_stmt = $conn->prepare($status_sql);
    $status_stmt->execute([":id" => $id]);

    if ($status_stmt->rowCount() !== 1) {
        throw new Exception("Unable to update purchase status.");
    }

    $conn->commit();

    header("Location: purchase_details.php?id=" . $id . "&received=1");
    exit;

} catch (Throwable $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    die("Purchase receiving failed: " . htmlspecialchars($e->getMessage()));
}
