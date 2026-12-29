
<?php
session_start();

require_once __DIR__ . "/../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

$sql = "SELECT
            s.id,
            s.invoice_number,
            s.sale_date,
            s.subtotal,
            s.cgst,
            s.sgst,
            s.igst,
            s.discount,
            s.grand_total,
            s.status,
            c.customer_name
        FROM sales s
        LEFT JOIN customers c ON s.customer_id = c.id
        ORDER BY s.id DESC";

$stmt = $conn->query($sql);
$sales = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Sales</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">
<div class="d-flex">

    <!-- Sidebar -->
    <?php require_once __DIR__ . "/../../includes/sidebar.php"; ?>
<div class="container mt-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3>All Sales</h3>

        <a href="add_sale.php" class="btn btn-primary">
            + Add New Sale
        </a>
    </div>

    <div class="card shadow">
        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover">

                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>Invoice Number</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Subtotal</th>
                            <th>Discount</th>
                            <th>Grand Total</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (count($sales) > 0): ?>

                        <?php foreach ($sales as $index => $sale): ?>

                            <tr>
                                <td><?= $index + 1 ?></td>

                                <td>
                                    <?= htmlspecialchars($sale["invoice_number"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($sale["customer_name"] ?? "Walk-in Customer") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($sale["sale_date"]) ?>
                                </td>

                                <td>
                                    ₹<?= number_format($sale["subtotal"], 2) ?>
                                </td>

                                <td>
                                    ₹<?= number_format($sale["discount"], 2) ?>
                                </td>

                                <td>
                                    ₹<?= number_format($sale["grand_total"], 2) ?>
                                </td>

                                <td>
                                    <?php if ($sale["status"] === "completed"): ?>
                                        <span class="badge bg-success">Completed</span>

                                    <?php elseif ($sale["status"] === "draft"): ?>
                                        <span class="badge bg-warning text-dark">Draft</span>

                                    <?php else: ?>
                                        <span class="badge bg-danger">Cancelled</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <a href="sale_details.php?id=<?= (int) $sale["id"] ?>"
                                       class="btn btn-sm btn-info">
                                        View
                                    </a>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="9" class="text-center">
                                No sales found.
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
