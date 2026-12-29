
<?php
session_start();
require_once __DIR__ . "/../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

$from_date = $_GET["from_date"] ?? "";
$to_date = $_GET["to_date"] ?? "";
$error = "";

function validDate($date) {
    $parsed = DateTime::createFromFormat("!Y-m-d", $date);
    return $parsed && $parsed->format("Y-m-d") === $date;
}

if (($from_date !== "" && !validDate($from_date)) ||
    ($to_date !== "" && !validDate($to_date))) {
    $error = "Please enter valid dates.";
}

if ($from_date !== "" && $to_date !== "" && $from_date > $to_date) {
    $error = "From date cannot be later than To date.";
}

$where = " WHERE p.status = 'received' ";
$params = [];

if ($from_date !== "" && $to_date !== "" && $error === "") {
    $where .= " AND p.purchase_date BETWEEN :from_date AND :to_date";
    $params[":from_date"] = $from_date;
    $params[":to_date"] = $to_date;
}

if ($error === "") {
    $sql = "
        SELECT
            COUNT(*) AS total_purchases,
            COALESCE(SUM(p.subtotal), 0) AS subtotal,
            COALESCE(SUM(p.cgst), 0) AS cgst,
            COALESCE(SUM(p.sgst), 0) AS sgst,
            COALESCE(SUM(p.igst), 0) AS igst,
            COALESCE(SUM(p.grand_total), 0) AS total_amount
        FROM purchases p
        $where
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $summary = $stmt->fetch();

    $sql = "
        SELECT p.*, s.supplier_name
        FROM purchases p
        JOIN suppliers s ON p.supplier_id = s.id
        $where
        ORDER BY p.purchase_date DESC, p.id DESC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $purchases = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Purchase Report</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="d-flex">

    <!-- Sidebar -->
    <?php require_once __DIR__ . "/../../includes/sidebar.php"; ?>
<div class="container mt-4">

    <h2 class="mb-4">Purchase Report</h2>

    <form method="GET" class="card card-body mb-4">
        <div class="row">
            <div class="col-md-4">
                <label class="form-label">From Date</label>
                <input type="date" name="from_date"
                       class="form-control"
                       value="<?= htmlspecialchars($from_date) ?>">
            </div>

            <div class="col-md-4">
                <label class="form-label">To Date</label>
                <input type="date" name="to_date"
                       class="form-control"
                       value="<?= htmlspecialchars($to_date) ?>">
            </div>

            <div class="col-md-4 d-flex align-items-end gap-2">
                <button class="btn btn-primary">Generate Report</button>
                <a href="purchase_report.php" class="btn btn-secondary">Reset</a>
            </div>
        </div>
    </form>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php else: ?>

        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card p-3 mb-3">
                    <h6>Total Received Purchases</h6>
                    <h3><?= $summary["total_purchases"] ?></h3>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card p-3 mb-3">
                    <h6>Total Purchase Amount</h6>
                    <h3>₹<?= number_format($summary["total_amount"], 2) ?></h3>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card p-3 mb-3">
                    <h6>Total GST</h6>
                    <h3>₹<?= number_format(
                        $summary["cgst"] +
                        $summary["sgst"] +
                        $summary["igst"], 2
                    ) ?></h3>
                </div>
            </div>
        </div>

        <div class="card p-3">
            <h5>Purchase Details</h5>

            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th>Purchase No</th>
                            <th>Date</th>
                            <th>Supplier</th>
                            <th>Subtotal</th>
                            <th>GST</th>
                            <th>Grand Total</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if (count($purchases) > 0): ?>
                        <?php foreach ($purchases as $purchase): ?>
                            <?php
                            $gst = $purchase["cgst"] +
                                   $purchase["sgst"] +
                                   $purchase["igst"];
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($purchase["purchase_number"]) ?></td>
                                <td><?= htmlspecialchars($purchase["purchase_date"]) ?></td>
                                <td><?= htmlspecialchars($purchase["supplier_name"]) ?></td>
                                <td>₹<?= number_format($purchase["subtotal"], 2) ?></td>
                                <td>₹<?= number_format($gst, 2) ?></td>
                                <td>₹<?= number_format($purchase["grand_total"], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center">
                                No received purchases found.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php endif; ?>

    <a href="../dashboard.php" class="btn btn-secondary mt-3">
        Back to Dashboard
    </a>

</div>
                    </div>
</body>
</html>
