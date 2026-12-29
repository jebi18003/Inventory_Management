
<?php
session_start();

require_once __DIR__ . "/../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

$payment_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$payment_id) {
    die("Invalid payment ID.");
}

// Get payment details
$sql = "SELECT
            p.*,
            u.name AS received_by,
            s.invoice_number,
            s.grand_total AS sale_total,
            pu.purchase_number,
            pu.grand_total AS purchase_total
        FROM payments p
        LEFT JOIN users u ON p.received_by = u.id
        LEFT JOIN sales s ON p.sale_id = s.id
        LEFT JOIN purchases pu ON p.purchase_id = pu.id
        WHERE p.id = :id";

$stmt = $conn->prepare($sql);
$stmt->execute(["id" => $payment_id]);
$payment = $stmt->fetch();

if (!$payment) {
    die("Payment not found.");
}

// Determine payment type and invoice
if ($payment["sale_id"] !== null) {

    $payment_type = "Customer Payment";
    $invoice_number = $payment["invoice_number"];
    $invoice_total = (float) $payment["sale_total"];

    $sumStmt = $conn->prepare(
        "SELECT COALESCE(SUM(amount), 0)
         FROM payments
         WHERE sale_id = :id"
    );

    $sumStmt->execute(["id" => $payment["sale_id"]]);

} else {

    $payment_type = "Supplier Payment";
    $invoice_number = $payment["purchase_number"];
    $invoice_total = (float) $payment["purchase_total"];

    $sumStmt = $conn->prepare(
        "SELECT COALESCE(SUM(amount), 0)
         FROM payments
         WHERE purchase_id = :id"
    );

    $sumStmt->execute(["id" => $payment["purchase_id"]]);
}

$total_paid = (float) $sumStmt->fetchColumn();
$balance = max(0, $invoice_total - $total_paid);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Payment Details</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">
<div class="d-flex">

    <!-- Sidebar -->
    <?php require_once __DIR__ . "/../../includes/sidebar.php"; ?>
<div class="container mt-5">

    <div class="card shadow p-4">

        <h3 class="mb-4">Payment Details</h3>

        <h5>Payment Information</h5>

        <table class="table table-bordered">

            <tr>
                <th>Payment Type</th>
                <td><?= htmlspecialchars($payment_type) ?></td>
            </tr>

            <tr>
                <th>Invoice Number</th>
                <td><?= htmlspecialchars($invoice_number ?? "N/A") ?></td>
            </tr>

            <tr>
                <th>Payment Date</th>
                <td><?= htmlspecialchars($payment["payment_date"]) ?></td>
            </tr>

            <tr>
                <th>Payment Amount</th>
                <td>
                    ₹<?= number_format($payment["amount"], 2) ?>
                </td>
            </tr>

            <tr>
                <th>Payment Method</th>
                <td>
                    <?= htmlspecialchars(
                        ucwords(str_replace("_", " ", $payment["payment_method"]))
                    ) ?>
                </td>
            </tr>

            <tr>
                <th>Reference Number</th>
                <td>
                    <?= htmlspecialchars($payment["reference_number"] ?? "-") ?>
                </td>
            </tr>

            <tr>
                <th>Received By</th>
                <td>
                    <?= htmlspecialchars($payment["received_by"] ?? "Unknown") ?>
                </td>
            </tr>

            <tr>
                <th>Notes</th>
                <td>
                    <?= htmlspecialchars($payment["notes"] ?? "-") ?>
                </td>
            </tr>

        </table>

        <h5 class="mt-4">Invoice Payment Summary</h5>

        <table class="table table-bordered">

            <tr>
                <th>Invoice Total</th>
                <td>₹<?= number_format($invoice_total, 2) ?></td>
            </tr>

            <tr>
                <th>Total Paid</th>
                <td class="text-success">
                    ₹<?= number_format($total_paid, 2) ?>
                </td>
            </tr>

            <tr class="table-warning">
                <th>Pending Balance</th>
                <th>₹<?= number_format($balance, 2) ?></th>
            </tr>

        </table>

        <a href="view_payments.php" class="btn btn-secondary">
            Back to Payments
        </a>

    </div>

</div>
</div>
</body>
</html>
