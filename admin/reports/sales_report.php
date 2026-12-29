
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

// Validate dates
if (
    ($from_date !== "" && !DateTime::createFromFormat("Y-m-d", $from_date)) ||
    ($to_date !== "" && !DateTime::createFromFormat("Y-m-d", $to_date))
) {
    $error = "Please enter valid dates.";
}

if ($from_date !== "" && $to_date !== "" && $from_date > $to_date) {
    $error = "From date cannot be later than To date.";
}

$params = [];
$where = " WHERE s.status = 'completed' ";

if ($from_date !== "" && $to_date !== "" && $error === "") {
    $where .= " AND s.sale_date BETWEEN :from_date AND :to_date";
    $params[":from_date"] = $from_date;
    $params[":to_date"] = $to_date;
}

if ($error === "") {

    // Summary
    $summary_sql = "
        SELECT
            COUNT(*) AS total_invoices,
            COALESCE(SUM(s.subtotal), 0) AS subtotal,
            COALESCE(SUM(s.cgst), 0) AS cgst,
            COALESCE(SUM(s.sgst), 0) AS sgst,
            COALESCE(SUM(s.igst), 0) AS igst,
            COALESCE(SUM(s.discount), 0) AS discount,
            COALESCE(SUM(s.grand_total), 0) AS total_sales
        FROM sales s
        $where
    ";

    $summary_stmt = $conn->prepare($summary_sql);
    $summary_stmt->execute($params);
    $summary = $summary_stmt->fetch();

    // Invoice list
    $sales_sql = "
        SELECT
            s.*,
            c.customer_name
        FROM sales s
        LEFT JOIN customers c ON s.customer_id = c.id
        $where
        ORDER BY s.sale_date DESC, s.id DESC
    ";

    $sales_stmt = $conn->prepare($sales_sql);
    $sales_stmt->execute($params);
    $sales = $sales_stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Sales Report</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
<div class="d-flex">

    <!-- Sidebar -->
    <?php require_once __DIR__ . "/../../includes/sidebar.php"; ?>
<div class="container mt-4">

    <h2 class="mb-4">Sales Report</h2>
<!-- 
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
                <button type="submit" class="btn btn-primary">
                    Generate Report
                </button>

                <a href="sales_report.php" class="btn btn-secondary">
                    Reset
                </a>
            </div>

        </div>
    </form> -->

    <?php if ($error !== ""): ?>

        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>

    <?php else: ?>

        <div class="row mb-4">

            <div class="col-md-3">
                <div class="card p-3 mb-3">
                    <h6>Total Invoices</h6>
                    <h3><?= $summary["total_invoices"] ?></h3>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card p-3 mb-3">
                    <h6>Total Sales</h6>
                    <h3>₹<?= number_format($summary["total_sales"], 2) ?></h3>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card p-3 mb-3">
                    <h6>Total GST</h6>
                    <h3>
                        ₹<?= number_format(
                            $summary["cgst"] +
                            $summary["sgst"] +
                            $summary["igst"], 2
                        ) ?>
                    </h3>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card p-3 mb-3">
                    <h6>Total Discount</h6>
                    <h3>₹<?= number_format($summary["discount"], 2) ?></h3>
                </div>
            </div>

        </div>

        <div class="card p-3">

            <h5 class="mb-3">Sales Details</h5>

            <div class="table-responsive">
                <table class="table table-bordered table-striped">

                    <thead class="table-dark">
                        <tr>
                            <th>Invoice No</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Subtotal</th>
                            <th>Discount</th>
                            <th>GST</th>
                            <th>Grand Total</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (count($sales) > 0): ?>

                        <?php foreach ($sales as $sale): ?>

                            <?php
                            $gst = $sale["cgst"] +
                                   $sale["sgst"] +
                                   $sale["igst"];
                            ?>

                            <tr>
                                <td><?= htmlspecialchars($sale["invoice_number"]) ?></td>

                                <td><?= htmlspecialchars($sale["sale_date"]) ?></td>

                                <td>
                                    <?= htmlspecialchars(
                                        $sale["customer_name"] ?? "Walk-in Customer"
                                    ) ?>
                                </td>

                                <td>₹<?= number_format($sale["subtotal"], 2) ?></td>

                                <td>₹<?= number_format($sale["discount"], 2) ?></td>

                                <td>₹<?= number_format($gst, 2) ?></td>

                                <td>
                                    <strong>
                                        ₹<?= number_format($sale["grand_total"], 2) ?>
                                    </strong>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="text-center">
                                No completed sales found.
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
