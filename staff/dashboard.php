
<?php
session_start();

require_once __DIR__ . "/../config/db.php";

// Allow only logged-in staff
if (
    !isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "staff"
) {
    header("Location: ../login.php");
    exit;
}

// Total active products
$product_sql = "
    SELECT COUNT(*) 
    FROM products 
    WHERE status = 'active'
";
$total_products = $conn->query($product_sql)->fetchColumn();

// Total customers
$customer_sql = "SELECT COUNT(*) FROM customers";
$total_customers = $conn->query($customer_sql)->fetchColumn();

// Total suppliers
$supplier_sql = "SELECT COUNT(*) FROM suppliers";
$total_suppliers = $conn->query($supplier_sql)->fetchColumn();

// Low stock products
$stock_sql = "
    SELECT COUNT(*)
    FROM products
    WHERE status = 'active'
    AND stock_quantity <= reorder_level
";
$low_stock = $conn->query($stock_sql)->fetchColumn();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Staff Dashboard</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-dark">
    <div class="container-fluid">
        <span class="navbar-brand">Inventory Management - Staff</span>

        <div class="text-white">
            Welcome, <?= htmlspecialchars($_SESSION["name"]) ?>

            <a href="../logout.php" class="btn btn-danger btn-sm ms-3">
                Logout
            </a>
        </div>
    </div>
</nav>

<div class="container mt-4">

    <h2>Staff Dashboard</h2>
    <p>Welcome to your inventory management dashboard.</p>

    <div class="row mt-4">

        <div class="col-md-3 mb-3">
            <div class="card p-3 shadow-sm">
                <h6>Active Products</h6>
                <h2><?= $total_products ?></h2>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="card p-3 shadow-sm">
                <h6>Total Customers</h6>
                <h2><?= $total_customers ?></h2>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="card p-3 shadow-sm">
                <h6>Total Suppliers</h6>
                <h2><?= $total_suppliers ?></h2>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="card p-3 shadow-sm">
                <h6>Low Stock Products</h6>
                <h2 class="text-danger"><?= $low_stock ?></h2>
            </div>
        </div>

    </div>

    <div class="card p-4 mt-3">
        <h5>Quick Links</h5>

        <div class="d-flex flex-wrap gap-2 mt-3">
            <a href="../admin/products/view_products.php"
               class="btn btn-primary">
                View Products
            </a>

            <a href="../admin/stock/stock_report.php"
               class="btn btn-warning">
                Stock Report
            </a>

            <a href="../admin/stock/low_stock_alert.php"
               class="btn btn-danger">
                Low Stock Alerts
            </a>
        </div>
    </div>

</div>

</body>
</html>
