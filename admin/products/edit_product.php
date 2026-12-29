
<?php
session_start();

require_once __DIR__ . "/../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id) {
    die("Invalid product ID.");
}

$error = "";
$success = "";

// Get product
$stmt = $conn->prepare("SELECT * FROM products WHERE id = :id");
$stmt->execute([":id" => $id]);

$product = $stmt->fetch();

if (!$product) {
    die("Product not found.");
}

// Get categories
$category_stmt = $conn->prepare(
    "SELECT id, category_name FROM categories ORDER BY category_name"
);
$category_stmt->execute();
$categories = $category_stmt->fetchAll();

// Update product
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
    $reorder_level = $_POST["reorder_level"];
    $status = $_POST["status"];

    if (
        $product_name === "" ||
        $product_code === "" ||
        $unit === "" ||
        !is_numeric($purchase_price) ||
        !is_numeric($selling_price) ||
        !is_numeric($gst_rate) ||
        !is_numeric($reorder_level)
    ) {
        $error = "Please enter valid product details.";
    } elseif (
        $purchase_price < 0 ||
        $selling_price < 0 ||
        $gst_rate < 0 || $gst_rate > 100 ||
        $reorder_level < 0 ||
        !in_array($status, ["active", "inactive"], true)
    ) {
        $error = "Please check the entered values.";
    } else {

        try {

            $sql = "UPDATE products SET
                    category_id = :category_id,
                    product_name = :product_name,
                    product_code = :product_code,
                    hsn_code = :hsn_code,
                    unit = :unit,
                    purchase_price = :purchase_price,
                    selling_price = :selling_price,
                    gst_rate = :gst_rate,
                    reorder_level = :reorder_level,
                    status = :status
                    WHERE id = :id";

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
                ":reorder_level" => $reorder_level,
                ":status" => $status,
                ":id" => $id
            ]);

            $success = "Product updated successfully!";

            // Refresh product details
            $stmt = $conn->prepare("SELECT * FROM products WHERE id = :id");
            $stmt->execute([":id" => $id]);
            $product = $stmt->fetch();

        } catch (PDOException $e) {

            if ($e->getCode() == "23000") {
                $error = "This product code already exists.";
            } else {
                $error = "Unable to update product.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Product</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
<div class="d-flex">

    <!-- Sidebar -->
    <?php require_once __DIR__ . "/../../includes/sidebar.php"; ?>
<div class="container mt-4">

    <h2 class="mb-4">Edit Product</h2>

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

        <label class="form-label">Product Name</label>
        <input type="text" name="product_name" class="form-control mb-3"
               value="<?= htmlspecialchars($product['product_name']) ?>" required>

        <label class="form-label">Product Code</label>
        <input type="text" name="product_code" class="form-control mb-3"
               value="<?= htmlspecialchars($product['product_code']) ?>" required>

        <label class="form-label">Category</label>
        <select name="category_id" class="form-select mb-3">
            <option value="">Select Category</option>

            <?php foreach ($categories as $category): ?>
                <option value="<?= $category['id'] ?>"
                    <?= $product['category_id'] == $category['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($category['category_name']) ?>
                </option>
            <?php endforeach; ?>

        </select>

        <label class="form-label">HSN Code</label>
        <input type="text" name="hsn_code" class="form-control mb-3"
               value="<?= htmlspecialchars($product['hsn_code'] ?? '') ?>">

        <label class="form-label">Unit</label>
        <input type="text" name="unit" class="form-control mb-3"
               value="<?= htmlspecialchars($product['unit']) ?>" required>

        <label class="form-label">Purchase Price</label>
        <input type="number" step="0.01" min="0" name="purchase_price"
               class="form-control mb-3"
               value="<?= htmlspecialchars($product['purchase_price']) ?>" required>

        <label class="form-label">Selling Price</label>
        <input type="number" step="0.01" min="0" name="selling_price"
               class="form-control mb-3"
               value="<?= htmlspecialchars($product['selling_price']) ?>" required>

        <label class="form-label">GST Rate (%)</label>
        <input type="number" step="0.01" min="0" max="100"
               name="gst_rate" class="form-control mb-3"
               value="<?= htmlspecialchars($product['gst_rate']) ?>" required>

        <label class="form-label">Current Stock</label>
        <input type="number" class="form-control mb-3"
               value="<?= htmlspecialchars($product['stock_quantity']) ?>"
               readonly>

        <label class="form-label">Reorder Level</label>
        <input type="number" min="0" name="reorder_level"
               class="form-control mb-3"
               value="<?= htmlspecialchars($product['reorder_level']) ?>" required>

        <label class="form-label">Status</label>
        <select name="status" class="form-select mb-3">
            <option value="active" <?= $product['status'] == 'active' ? 'selected' : '' ?>>
                Active
            </option>

            <option value="inactive" <?= $product['status'] == 'inactive' ? 'selected' : '' ?>>
                Inactive
            </option>
        </select>

        <button type="submit" class="btn btn-primary">
            Update Product
        </button>

        <a href="view_products.php" class="btn btn-secondary mt-2">
            Back
        </a>

    </form>

</div>
            </div>
</body>
</html>
