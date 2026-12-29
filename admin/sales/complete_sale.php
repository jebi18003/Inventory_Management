
<?php
session_start();

require_once __DIR__ . "/../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: view_sales.php");
    exit;
}

$sale_id = filter_input(INPUT_POST, "sale_id", FILTER_VALIDATE_INT);

if (!$sale_id) {
    die("Invalid sale ID.");
}

try {

    $conn->beginTransaction();

    // Lock the sale record
    $saleStmt = $conn->prepare(
        "SELECT id, status
         FROM sales
         WHERE id = :id
         FOR UPDATE"
    );

    $saleStmt->execute(["id" => $sale_id]);
    $sale = $saleStmt->fetch();

    if (!$sale) {
        throw new Exception("Sale not found.");
    }

    if ($sale["status"] !== "draft") {
        throw new Exception("This sale is already completed or cancelled.");
    }

    // Get sale items
    $itemStmt = $conn->prepare(
        "SELECT product_id, quantity
         FROM sale_items
         WHERE sale_id = :sale_id"
    );

    $itemStmt->execute(["sale_id" => $sale_id]);
    $items = $itemStmt->fetchAll();

    if (empty($items)) {
        throw new Exception("No products found in this sale.");
    }

    foreach ($items as $item) {

        $product_id = (int) $item["product_id"];
        $quantity = (int) $item["quantity"];

        // Lock product stock
        $productStmt = $conn->prepare(
            "SELECT stock_quantity
             FROM products
             WHERE id = :id
             FOR UPDATE"
        );

        $productStmt->execute(["id" => $product_id]);
        $product = $productStmt->fetch();

        if (!$product) {
            throw new Exception("Product not found.");
        }

        if ($product["stock_quantity"] < $quantity) {
            throw new Exception(
                "Insufficient stock for product ID: " . $product_id
            );
        }

        // Reduce stock
        $updateStmt = $conn->prepare(
            "UPDATE products
             SET stock_quantity = stock_quantity - :quantity
             WHERE id = :id"
        );

        $updateStmt->execute([
            "quantity" => $quantity,
            "id" => $product_id
        ]);

        // Record stock movement
        $movementStmt = $conn->prepare(
            "INSERT INTO stock_movements
             (product_id, movement_type, reference_type,
              reference_id, quantity_change, note, created_by)
             VALUES
             (:product_id, 'sale', 'sale',
              :reference_id, :quantity_change, :note, :user_id)"
        );

        $movementStmt->execute([
            "product_id" => $product_id,
            "reference_id" => $sale_id,
            "quantity_change" => -$quantity,
            "note" => "Stock reduced for completed sale",
            "user_id" => $_SESSION["user_id"]
        ]);
    }

    // Update sale status
    $updateSale = $conn->prepare(
        "UPDATE sales
         SET status = 'completed'
         WHERE id = :id AND status = 'draft'"
    );

    $updateSale->execute(["id" => $sale_id]);

    $conn->commit();

    header("Location: sale_details.php?id=" . $sale_id . "&completed=1");
    exit;

} catch (Throwable $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    die("Sale completion failed: " . htmlspecialchars($e->getMessage()));
}
?>
