
<?php
session_start();

require_once __DIR__ . "/../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

// Fetch low-stock and out-of-stock products
$sql = "
    SELECT
        p.id,
        p.product_name,
        p.product_code,
        p.stock_quantity,
        p.reorder_level,
        p.unit,
        c.category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.status = 'active'
      AND p.stock_quantity <= p.reorder_level
    ORDER BY p.stock_quantity ASC
";

$stmt = $conn->prepare($sql);
$stmt->execute();
$products = $stmt->fetchAll();

$total_alerts = count($products);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Low Stock Alerts</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
<div class="d-flex">

    <!-- Sidebar -->
    <?php require_once __DIR__ . "/../../includes/sidebar.php"; ?>
<div class="container mt-4">

    <h2 class="mb-3">Low Stock Alerts</h2>

    <div class="alert alert-warning">
        <strong><?= $total_alerts ?></strong>
        product(s) need stock attention.
    </div>

    <div class="card p-3">

        <div class="table-responsive">
            <table class="table table-bordered table-striped">

                <thead class="table-dark">
                    <tr>
                        <th>Product Code</th>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Available Stock</th>
                        <th>Reorder Level</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($total_alerts > 0): ?>

                    <?php foreach ($products as $product): ?>

                        <tr>
                            <td><?= htmlspecialchars($product["product_code"]) ?></td>

                            <td><?= htmlspecialchars($product["product_name"]) ?></td>

                            <td><?= htmlspecialchars($product["category_name"] ?? "No Category") ?></td>

                            <td>
                                <?= htmlspecialchars($product["stock_quantity"]) ?>
                                <?= htmlspecialchars($product["unit"]) ?>
                            </td>

                            <td><?= htmlspecialchars($product["reorder_level"]) ?></td>

                            <td>
                                <?php if ($product["stock_quantity"] == 0): ?>
                                    <span class="badge bg-danger">Out of Stock</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Low Stock</span>
                                <?php endif; ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="text-center">
                            No low-stock products found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>
        </div>

    </div>

    <a href="stock_report.php" class="btn btn-secondary mt-3">
        Back to Stock Report
    </a>

</div>
                </div>

</body>
</html>
