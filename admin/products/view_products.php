
<?php
session_start();

require_once __DIR__ . "/../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

$sql = "SELECT p.*, c.category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        ORDER BY p.id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute();

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Products</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
<div class="d-flex">

    <!-- Sidebar -->
    <?php require_once __DIR__ . "/../../includes/sidebar.php"; ?>
<div class="container-fluid mt-4">

    <h2 class="mb-4">Product Management</h2>

    <a href="add_product.php" class="btn btn-primary mb-3">
        + Add Product
    </a>

    <div class="table-responsive">
        <table class="table table-bordered table-striped bg-white">

            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Product Name</th>
                    <th>Code</th>
                    <th>Category</th>
                    <th>Purchase Price</th>
                    <th>Selling Price</th>
                    <th>GST</th>
                    <th>Stock</th>
                    <th>Reorder Level</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

            <?php if (count($products) > 0): ?>

                <?php foreach ($products as $product): ?>

                    <tr>
                        <td><?= $product["id"] ?></td>

                        <td><?= htmlspecialchars($product["product_name"]) ?></td>

                        <td><?= htmlspecialchars($product["product_code"]) ?></td>

                        <td>
                            <?= htmlspecialchars($product["category_name"] ?? "No Category") ?>
                        </td>

                        <td>₹<?= number_format($product["purchase_price"], 2) ?></td>

                        <td>₹<?= number_format($product["selling_price"], 2) ?></td>

                        <td><?= $product["gst_rate"] ?>%</td>

                        <td>
                            <?php if ($product["stock_quantity"] <= $product["reorder_level"]): ?>
                                <span class="text-danger fw-bold">
                                    <?= $product["stock_quantity"] ?>
                                </span>
                            <?php else: ?>
                                <?= $product["stock_quantity"] ?>
                            <?php endif; ?>
                        </td>

                        <td><?= $product["reorder_level"] ?></td>

                        <td>
                            <?= htmlspecialchars(ucfirst($product["status"])) ?>
                        </td>

                        <td>
                            <a href="edit_product.php?id=<?= $product['id'] ?>"
                               class="btn btn-sm btn-warning">
                                Edit
                            </a>

                            <form method="POST"
                                  action="delete_product.php"
                                  class="d-inline"
                                  onsubmit="return confirm('Are you sure you want to change this product status?');">

                                <input type="hidden" name="id"
                                       value="<?= $product['id'] ?>">

                                <button type="submit" class="btn btn-sm btn-danger">
                                    Deactivate
                                </button>

                            </form>
                        </td>
                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="11" class="text-center">
                        No products found.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>
    </div>

</div>
</div>

</body>
</html>
