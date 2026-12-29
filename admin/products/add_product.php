
<?php
session_start();

require_once __DIR__ . "/../../config/db.php";

// Admin access
if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

$success = "";
$error = "";

// Fetch categories
$category_sql = "SELECT id, category_name FROM categories ORDER BY category_name";
$category_stmt = $conn->prepare($category_sql);
$category_stmt->execute();
$categories = $category_stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $category_id = !empty($_POST["category_id"])
        ? (int) $_POST["category_id"] : null;

    $product_name = trim($_POST["product_name"]);
    $product_code = trim($_POST["product_code"]);
    $hsn_code = trim($_POST["hsn_code"]);
    $unit = trim($_POST["unit"]);
    $purchase_price = $_POST["purchase_price"];
    $selling_price = $_POST["selling_price"];
    $gst_rate = $_POST["gst_rate"];
    $stock_quantity = $_POST["stock_quantity"];
    $reorder_level = $_POST["reorder_level"];

    if (
        $product_name === "" ||
        $product_code === "" ||
        $unit === "" ||
        !is_numeric($purchase_price) ||
        !is_numeric($selling_price) ||
        !is_numeric($gst_rate) ||
        !is_numeric($stock_quantity) ||
        !is_numeric($reorder_level)
    ) {
        $error = "Please enter all required fields correctly.";
    } elseif (
        $purchase_price < 0 ||
        $selling_price < 0 ||
        $gst_rate < 0 || $gst_rate > 100 ||
        $stock_quantity < 0 ||
        $reorder_level < 0
    ) {
        $error = "Please enter valid non-negative values. GST must be between 0 and 100.";
    } else {

        try {
            $conn->beginTransaction();

            $sql = "INSERT INTO products
                (category_id, product_name, product_code, hsn_code,
                 unit, purchase_price, selling_price, gst_rate,
                 stock_quantity, reorder_level, status)
                VALUES
                (:category_id, :product_name, :product_code, :hsn_code,
                 :unit, :purchase_price, :selling_price, :gst_rate,
                 :stock_quantity, :reorder_level, 'active')";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ":category_id" => $category_id,
                ":product_name" => $product_name,
                ":product_code" => $product_code,
                ":hsn_code" => $hsn_code ?: null,
                ":unit" => $unit,
                ":purchase_price" => $purchase_price,
                ":selling_price" => $selling_price,
                ":gst_rate" => $gst_rate,
                ":stock_quantity" => $stock_quantity,
                ":reorder_level" => $reorder_level
            ]);

            $product_id = $conn->lastInsertId();

            // Record opening stock in stock_movements
            if ((float)$stock_quantity > 0) {

                $movement_sql = "INSERT INTO stock_movements
                    (product_id, movement_type, reference_type,
                     reference_id, quantity_change, note, created_by)
                    VALUES
                    (:product_id, 'adjustment', 'opening_stock',
                     :reference_id, :quantity_change, :note, :created_by)";

                $movement_stmt = $conn->prepare($movement_sql);

                $movement_stmt->execute([
                    ":product_id" => $product_id,
                    ":reference_id" => $product_id,
                    ":quantity_change" => $stock_quantity,
                    ":note" => "Opening stock",
                    ":created_by" => $_SESSION["user_id"]
                ]);
            }

            $conn->commit();

            $success = "Product added successfully!";

        } catch (PDOException $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            if ($e->getCode() == "23000") {
                $error = "This product code already exists.";
            } else {
                $error = "Unable to add product. Please check your database structure.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Product</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
<div class="d-flex">

    <!-- Sidebar -->
    <?php require_once __DIR__ . "/../../includes/sidebar.php"; ?>
<div class="container mt-4">

    <h2 class="mb-4">Add New Product</h2>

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

    <form method="POST" class="card p-4 shadow-sm">

        <div class="row">

            <div class="col-md-6 mb-3">
                <label class="form-label">Product Name *</label>
                <input type="text" name="product_name" class="form-control" required>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label">Product Code *</label>
                <input type="text" name="product_code" class="form-control" required>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label">Category</label>
                <select name="category_id" class="form-select">
                    <option value="">Select Category</option>

                    <?php foreach ($categories as $category): ?>
                        <option value="<?= $category['id'] ?>">
                            <?= htmlspecialchars($category['category_name']) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label">HSN Code</label>
                <input type="text" name="hsn_code" class="form-control">
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label">Unit *</label>
                <select name="unit" class="form-select" required>
                    <option value="Piece">Piece</option>
                    <option value="Kg">Kg</option>
                    <option value="Liter">Liter</option>
                    <option value="Box">Box</option>
                    <option value="Meter">Meter</option>
                </select>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label">Purchase Price *</label>
                <input type="number" step="0.01" min="0" name="purchase_price" class="form-control" required>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label">Selling Price *</label>
                <input type="number" step="0.01" min="0" name="selling_price" class="form-control" required>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label">GST Rate (%) *</label>
                <select name="gst_rate" class="form-select" required>
                    <option value="0">0%</option>
                    <option value="5">5%</option>
                    <option value="12">12%</option>
                    <option value="18">18%</option>
                    <option value="28">28%</option>
                </select>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label">Opening Stock *</label>
                <input type="number" min="0" step="1" name="stock_quantity" class="form-control" value="0" required>
            </div>

            <div class="col-md-6 mb-3">
                <label class="form-label">Reorder Level *</label>
                <input type="number" min="0" step="1" name="reorder_level" class="form-control" value="5" required>
            </div>

        </div>

        <button type="submit" class="btn btn-primary">Save Product</button>

        <a href="view_products.php" class="btn btn-secondary mt-2">
            View Products
        </a>

    </form>

</div>
                    </div>
</body>
</html>
