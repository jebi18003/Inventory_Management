
<?php
session_start();

require_once __DIR__ . "/../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

$error = "";
$success = "";

// Get customers
$customerStmt = $conn->query(
    "SELECT id, customer_name FROM customers ORDER BY customer_name"
);
$customers = $customerStmt->fetchAll();

// Get active products
$productStmt = $conn->query(
    "SELECT id, product_name, selling_price, gst_rate, stock_quantity
     FROM products
     WHERE status = 'active'
     ORDER BY product_name"
);
$products = $productStmt->fetchAll();

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $customer_id = !empty($_POST["customer_id"])
        ? (int) $_POST["customer_id"] : null;

    $product_id = (int) ($_POST["product_id"] ?? 0);
    $quantity = (int) ($_POST["quantity"] ?? 0);
    $discount = (float) ($_POST["discount"] ?? 0);

    try {

        if ($product_id <= 0 || $quantity <= 0 || $discount < 0) {
            throw new Exception("Please enter valid sale details.");
        }

        // Get product details from database
        $stmt = $conn->prepare(
            "SELECT selling_price, gst_rate
             FROM products
             WHERE id = :id AND status = 'active'"
        );

        $stmt->execute(["id" => $product_id]);
        $product = $stmt->fetch();

        if (!$product) {
            throw new Exception("Invalid product selected.");
        }

        $unit_price = (float) $product["selling_price"];
        $gst_rate = (float) $product["gst_rate"];

        $subtotal = $quantity * $unit_price;
        $tax_amount = $subtotal * $gst_rate / 100;
        $grand_total = $subtotal + $tax_amount - $discount;

        if ($discount > ($subtotal + $tax_amount)) {
            throw new Exception("Discount cannot exceed the sale total.");
        }

        // Create invoice number
        $invoice_number = "INV-" . date("YmdHis") . "-" . random_int(100, 999);

        $conn->beginTransaction();

        // Insert sale as draft
        $sql = "INSERT INTO sales
                (invoice_number, customer_id, sale_date,
                 subtotal, cgst, sgst, igst, discount,
                 grand_total, status, created_by)
                VALUES
                (:invoice, :customer, CURDATE(),
                 :subtotal, 0, 0, :igst, :discount,
                 :grand_total, 'draft', :user_id)";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            "invoice" => $invoice_number,
            "customer" => $customer_id,
            "subtotal" => $subtotal,
            "igst" => $tax_amount,
            "discount" => $discount,
            "grand_total" => $grand_total,
            "user_id" => $_SESSION["user_id"]
        ]);

        $sale_id = $conn->lastInsertId();

        // Insert sale item
        $itemSql = "INSERT INTO sale_items
                    (sale_id, product_id, quantity,
                     unit_price, gst_rate, tax_amount, total_amount)
                    VALUES
                    (:sale_id, :product_id, :quantity,
                     :price, :gst, :tax, :total)";

        $itemStmt = $conn->prepare($itemSql);

        $itemStmt->execute([
            "sale_id" => $sale_id,
            "product_id" => $product_id,
            "quantity" => $quantity,
            "price" => $unit_price,
            "gst" => $gst_rate,
            "tax" => $tax_amount,
            "total" => $subtotal + $tax_amount
        ]);

        $conn->commit();

        $success = "Sale saved successfully! Invoice: " . $invoice_number;

    } catch (Throwable $e) {

        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        $error = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Sale</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">
<div class="d-flex">

    <!-- Sidebar -->
    <?php require_once __DIR__ . "/../../includes/sidebar.php"; ?>
<div class="container mt-5">

    <div class="card shadow p-4">

        <h3 class="mb-4">Create New Sale</h3>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="mb-3">
                <label class="form-label">Select Customer</label>

                <select name="customer_id" class="form-select">
                    <option value="">Walk-in Customer</option>

                    <?php foreach ($customers as $customer): ?>
                        <option value="<?= $customer["id"] ?>">
                            <?= htmlspecialchars($customer["customer_name"]) ?>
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
                            - Stock: <?= $product["stock_quantity"] ?>
                            - Price: ₹<?= $product["selling_price"] ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Quantity</label>
                <input type="number" name="quantity"
                       class="form-control" min="1" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Discount (₹)</label>
                <input type="number" name="discount"
                       class="form-control" min="0"
                       step="0.01" value="0">
            </div>

            <button type="submit" class="btn btn-primary">
                Save Sale
            </button>

            <a href="view_sales.php" class="btn btn-secondary">
                View Sales
            </a>

        </form>

    </div>

</div>

                    </div>
</body>
</html>
