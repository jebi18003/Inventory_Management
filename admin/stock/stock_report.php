
<?php
session_start();

require_once __DIR__ . "/../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

$sql = "SELECT
            p.id,
            p.product_name,
            p.product_code,
            p.stock_quantity,
            p.reorder_level,
            p.unit,
            c.category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        ORDER BY p.product_name ASC";

$stmt = $conn->query($sql);
$products = $stmt->fetchAll();

// Calculate stock summary
$totalProducts = count($products);
$lowStock = 0;
$outOfStock = 0;

foreach ($products as $product) {
    if ($product["stock_quantity"] == 0) {
        $outOfStock++;
    } elseif ($product["stock_quantity"] <= $product["reorder_level"]) {
        $lowStock++;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Stock Report</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">
<div class="d-flex">

    <!-- Sidebar -->
    <?php require_once __DIR__ . "/../../includes/sidebar.php"; ?>
<div class="container mt-5">

    <h3 class="mb-4">Stock Management Report</h3>

    <!-- Summary Cards -->
    <div class="row mb-4">

        <div class="col-md-4 mb-3">
            <div class="card shadow p-3">
                <h6>Total Products</h6>
                <h3><?= $totalProducts ?></h3>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card shadow p-3">
                <h6>Low Stock Products</h6>
                <h3 class="text-warning"><?= $lowStock ?></h3>
            </div>
        </div>

        <div class="col-md-4 mb-3">
            <div class="card shadow p-3">
                <h6>Out of Stock Products</h6>
                <h3 class="text-danger"><?= $outOfStock ?></h3>
            </div>
        </div>

    </div>

    <!-- Stock Table -->
    <div class="card shadow">

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover">

                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>Product Name</th>
                            <th>Product Code</th>
                            <th>Category</th>
                            <th>Current Stock</th>
                            <th>Reorder Level</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($totalProducts > 0): ?>

                        <?php foreach ($products as $index => $product): ?>

                            <?php
                            $stock = (int) $product["stock_quantity"];
                            $reorder = (int) $product["reorder_level"];
                            ?>

                            <tr>

                                <td><?= $index + 1 ?></td>

                                <td>
                                    <?= htmlspecialchars($product["product_name"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($product["product_code"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($product["category_name"] ?? "Uncategorized") ?>
                                </td>

                                <td>
                                    <?= $stock ?>
                                    <?= htmlspecialchars($product["unit"]) ?>
                                </td>

                                <td><?= $reorder ?></td>

                                <td>

                                    <?php if ($stock == 0): ?>

                                        <span class="badge bg-danger">
                                            Out of Stock
                                        </span>

                                    <?php elseif ($stock <= $reorder): ?>

                                        <span class="badge bg-warning text-dark">
                                            Low Stock
                                        </span>

                                    <?php else: ?>

                                        <span class="badge bg-success">
                                            Available
                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="text-center">
                                No products found.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    <a href="../dashboard.php" class="btn btn-secondary mt-3">
        Back to Dashboard
    </a>

</div>
                    </div>

</body>
</html>
