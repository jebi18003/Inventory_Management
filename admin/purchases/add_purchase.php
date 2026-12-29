
<?php
session_start();

require_once __DIR__ . "/../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

$success = "";
$error = "";

// Fetch suppliers
$supplier_stmt = $conn->prepare(
    "SELECT id, supplier_name FROM suppliers ORDER BY supplier_name"
);
$supplier_stmt->execute();
$suppliers = $supplier_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch active products
$product_stmt = $conn->prepare(
    "SELECT id, product_name, purchase_price
     FROM products
     WHERE status = 'active'
     ORDER BY product_name"
);
$product_stmt->execute();
$products = $product_stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $supplier_id = filter_input(INPUT_POST, "supplier_id", FILTER_VALIDATE_INT);
    $product_id = filter_input(INPUT_POST, "product_id", FILTER_VALIDATE_INT);
    $quantity = filter_input(INPUT_POST, "quantity", FILTER_VALIDATE_INT);
    $purchase_price = $_POST["purchase_price"] ?? "";

    if (
        !$supplier_id ||
        !$product_id ||
        !$quantity ||
        !is_numeric($purchase_price) ||
        (float)$purchase_price < 0 ||
        (float)$purchase_price > 999999999
    ) {
        $error = "Please enter valid purchase details.";
    } else {

        try {
            // Check supplier
            $check_supplier = $conn->prepare(
                "SELECT id FROM suppliers WHERE id = :id"
            );
            $check_supplier->execute([":id" => $supplier_id]);

            // Check product and get GST rate
            $check_product = $conn->prepare(
                "SELECT id, gst_rate FROM products
                 WHERE id = :id AND status = 'active'"
            );
            $check_product->execute([":id" => $product_id]);
            $product = $check_product->fetch();

            if (!$check_supplier->fetch() || !$product) {
                $error = "Selected supplier or product is invalid.";
            } else {

                $gst_rate = (float)$product["gst_rate"];
                $subtotal = $quantity * (float)$purchase_price;
                $tax_amount = $subtotal * $gst_rate / 100;
                $grand_total = $subtotal + $tax_amount;

                $purchase_number = "PUR-" . date("YmdHis") . "-" . random_int(100, 999);

                $conn->beginTransaction();

                // Insert purchase
                $purchase_sql = "INSERT INTO purchases
                    (purchase_number, supplier_id, purchase_date,
                     subtotal, cgst, sgst, igst, grand_total,
                     status, notes, created_by)
                    VALUES
                    (:purchase_number, :supplier_id, CURDATE(),
                     :subtotal, 0, 0, :igst, :grand_total,
                     'draft', :notes, :created_by)";

                $purchase_stmt = $conn->prepare($purchase_sql);

                $purchase_stmt->execute([
                    ":purchase_number" => $purchase_number,
                    ":supplier_id" => $supplier_id,
                    ":subtotal" => $subtotal,
                    ":igst" => $tax_amount,
                    ":grand_total" => $grand_total,
                    ":notes" => "Practice purchase",
                    ":created_by" => $_SESSION["user_id"]
                ]);

                $purchase_id = $conn->lastInsertId();

                // Insert purchase item
                $item_sql = "INSERT INTO purchase_items
                    (purchase_id, product_id, quantity, unit_price,
                     gst_rate, tax_amount, total_amount)
                    VALUES
                    (:purchase_id, :product_id, :quantity, :unit_price,
                     :gst_rate, :tax_amount, :total_amount)";

                $item_stmt = $conn->prepare($item_sql);

                $item_stmt->execute([
                    ":purchase_id" => $purchase_id,
                    ":product_id" => $product_id,
                    ":quantity" => $quantity,
                    ":unit_price" => $purchase_price,
                    ":gst_rate" => $gst_rate,
                    ":tax_amount" => $tax_amount,
                    ":total_amount" => $grand_total
                ]);

                $conn->commit();

                $success = "Purchase created successfully! Purchase Number: " .
                           $purchase_number;
            }

        } catch (PDOException $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            $error = "Purchase creation failed. Please check your database structure.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Purchase</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">
<div class="d-flex">

    <!-- Sidebar -->
    <?php require_once __DIR__ . "/../../includes/sidebar.php"; ?>
<div class="container mt-5">

    <h2 class="mb-4">Add New Purchase</h2>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">

            <form method="POST">

                <div class="mb-3">
                    <label class="form-label">Select Supplier</label>

                    <select name="supplier_id" class="form-select" required>
                        <option value="">Choose Supplier</option>

                        <?php foreach ($suppliers as $supplier): ?>
                            <option value="<?= $supplier["id"] ?>">
                                <?= htmlspecialchars($supplier["supplier_name"]) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Select Product</label>

                    <select name="product_id" class="form-select" required>
                        <option value="">Choose Product</option>

                        <?php foreach ($products as $product): ?>
                            <option value="<?= $product["id"] ?>">
                                <?= htmlspecialchars($product["product_name"]) ?>
                                (₹<?= number_format($product["purchase_price"], 2) ?>)
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Quantity</label>
                    <input type="number" name="quantity"
                           class="form-control" min="1" step="1" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Purchase Price (Per Unit)</label>
                    <input type="number" name="purchase_price"
                           class="form-control" min="0" step="0.01" required>
                </div>

                <button type="submit" class="btn btn-primary">
                    Save Purchase
                </button>

                <a href="view_purchases.php" class="btn btn-secondary">
                    View Purchases
                </a>

            </form>

        </div>
    </div>

</div>
                        </div>
</body>
</html>



