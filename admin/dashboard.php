
<?php
session_start();

require_once __DIR__ . "/../config/db.php";

// Check Admin Login
if (
    !isset($_SESSION["user_id"]) ||
    $_SESSION["role"] !== "admin"
) {
    header("Location: ../login.php");
    exit();
}

// Total Products
$stmt = $conn->query("SELECT COUNT(*) FROM products WHERE status = 'active'");
$total_products = $stmt->fetchColumn();

// Total Categories
$stmt = $conn->query("SELECT COUNT(*) FROM categories");
$total_categories = $stmt->fetchColumn();

// Total Suppliers
$stmt = $conn->query("SELECT COUNT(*) FROM suppliers");
$total_suppliers = $stmt->fetchColumn();

// Total Customers
$stmt = $conn->query("SELECT COUNT(*) FROM customers");
$total_customers = $stmt->fetchColumn();

// Today's Sales
$stmt = $conn->prepare("
    SELECT COUNT(*)
    FROM sales
    WHERE sale_date = CURDATE()
    AND status = 'completed'
");
$stmt->execute();
$today_sales = $stmt->fetchColumn();

// Low Stock Products
$stmt = $conn->query("
    SELECT COUNT(*)
    FROM products
    WHERE stock_quantity <= reorder_level
    AND status = 'active'
");
$low_stock = $stmt->fetchColumn();

?>

<!DOCTYPE html>
<html>
<head>

    <title>Admin Dashboard</title>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            background: #f4f6f9;
        }

        .dashboard-content {
            flex: 1;
            min-width: 0;
            padding: 25px;
        }

        .stat-card {
            border: none;
            border-radius: 12px;
            transition: 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-4px);
        }

        .stat-card h2 {
            font-weight: bold;
        }
    </style>

</head>

<body>

<nav class="navbar navbar-dark bg-dark px-4">

    <span class="navbar-brand">
        Inventory Management
    </span>

    <div class="text-white">

        Welcome, <?= htmlspecialchars($_SESSION["name"]) ?>

        <a href="../logout.php" class="btn btn-danger btn-sm ms-3">
            Logout
        </a>

    </div>

</nav>

<div class="d-flex">

    <!-- Sidebar -->
    <?php require_once __DIR__ . "/../includes/sidebar.php"; ?>

    <!-- Dashboard Content -->
    <div class="dashboard-content">

        <h3 class="mb-4">Admin Dashboard</h3>

        <div class="row g-3">

            <div class="col-md-4 col-lg-3">
                <div class="card stat-card shadow-sm border-start border-primary border-4">
                    <div class="card-body">
                        <h6>Total Products</h6>
                        <h2><?= $total_products ?></h2>
                    </div>
                </div>
            </div>

            <div class="col-md-4 col-lg-3">
                <div class="card stat-card shadow-sm border-start border-success border-4">
                    <div class="card-body">
                        <h6>Total Categories</h6>
                        <h2><?= $total_categories ?></h2>
                    </div>
                </div>
            </div>

            <div class="col-md-4 col-lg-3">
                <div class="card stat-card shadow-sm border-start border-info border-4">
                    <div class="card-body">
                        <h6>Total Suppliers</h6>
                        <h2><?= $total_suppliers ?></h2>
                    </div>
                </div>
            </div>

            <div class="col-md-4 col-lg-3">
                <div class="card stat-card shadow-sm border-start border-warning border-4">
                    <div class="card-body">
                        <h6>Total Customers</h6>
                        <h2><?= $total_customers ?></h2>
                    </div>
                </div>
            </div>

            <div class="col-md-4 col-lg-3">
                <div class="card stat-card shadow-sm border-start border-success border-4">
                    <div class="card-body">
                        <h6>Today's Sales</h6>
                        <h2><?= $today_sales ?></h2>
                    </div>
                </div>
            </div>

            <div class="col-md-4 col-lg-3">
                <div class="card stat-card shadow-sm border-start border-danger border-4">
                    <div class="card-body">
                        <h6>Low Stock Products</h6>
                        <h2><?= $low_stock ?></h2>
                    </div>
                </div>
            </div>

        </div>

    </div>

</div>

</body>
</html>
