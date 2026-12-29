
<?php
session_start();

require_once __DIR__ . "/../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

$sql = "SELECT
            p.id,
            p.payment_date,
            p.amount,
            p.payment_method,
            p.reference_number,
            p.sale_id,
            p.purchase_id,
            p.notes,
            u.name AS received_by,

            s.invoice_number,
            s.grand_total AS sale_total,

            pu.purchase_number,
            pu.grand_total AS purchase_total

        FROM payments p

        LEFT JOIN sales s ON p.sale_id = s.id
        LEFT JOIN purchases pu ON p.purchase_id = pu.id
        LEFT JOIN users u ON p.received_by = u.id

        ORDER BY p.id DESC";

$stmt = $conn->query($sql);
$payments = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Payments</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">
<div class="d-flex">

    <!-- Sidebar -->
    <?php require_once __DIR__ . "/../../includes/sidebar.php"; ?>
<div class="container mt-5">

    <div class="d-flex justify-content-between align-items-center mb-4">

        <h3>All Payments</h3>

        <a href="add_payment.php" class="btn btn-primary">
            + Add Payment
        </a>

    </div>

    <div class="card shadow">

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover">

                    <thead class="table-dark">

                        <tr>
                            <th>#</th>
                            <th>Payment Type</th>
                            <th>Invoice Number</th>
                            <th>Payment Date</th>
                            <th>Amount</th>
                            <th>Payment Method</th>
                            <th>Reference</th>
                            <th>Received By</th>
                            <th>Action</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if (count($payments) > 0): ?>

                        <?php foreach ($payments as $index => $payment): ?>

                            <?php
                            if ($payment["sale_id"] !== null) {
                                $type = "Customer Payment";
                                $invoice = $payment["invoice_number"];
                            } else {
                                $type = "Supplier Payment";
                                $invoice = $payment["purchase_number"];
                            }
                            ?>

                            <tr>

                                <td><?= $index + 1 ?></td>

                                <td>
                                    <?= htmlspecialchars($type) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($invoice ?? "N/A") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($payment["payment_date"]) ?>
                                </td>

                                <td>
                                    ₹<?= number_format($payment["amount"], 2) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        ucwords(str_replace("_", " ", $payment["payment_method"]))
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($payment["reference_number"] ?? "-") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($payment["received_by"] ?? "Unknown") ?>
                                </td>

                                <td>

                                    <a href="payment_details.php?id=<?= (int) $payment["id"] ?>"
                                       class="btn btn-sm btn-info">
                                        View
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="9" class="text-center">
                                No payments found.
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
