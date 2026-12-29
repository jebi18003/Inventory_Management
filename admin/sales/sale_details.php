
<?php
session_start();

require_once __DIR__ . "/../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

$sale_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$sale_id) {
    die("Invalid sale ID.");
}

// Get sale details
$sql = "SELECT s.*, c.customer_name, c.phone, c.email
        FROM sales s
        LEFT JOIN customers c ON s.customer_id = c.id
        WHERE s.id = :id";

$stmt = $conn->prepare($sql);
$stmt->execute(["id" => $sale_id]);
$sale = $stmt->fetch();

if (!$sale) {
    die("Sale not found.");
}

// Get sale products
$itemSql = "SELECT si.*, p.product_name, p.product_code
            FROM sale_items si
            INNER JOIN products p ON si.product_id = p.id
            WHERE si.sale_id = :id";

$itemStmt = $conn->prepare($itemSql);
$itemStmt->execute(["id" => $sale_id]);
$items = $itemStmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Sale Details</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">
<div class="d-flex">

    <!-- Sidebar -->
    <?php require_once __DIR__ . "/../../includes/sidebar.php"; ?>
<div class="container mt-5">

    <div class="card shadow p-4">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3>Sale Details</h3>

            <span class="badge
                <?= $sale["status"] === "completed" ? "bg-success" :
                    ($sale["status"] === "draft" ? "bg-warning text-dark" : "bg-danger") ?>">
                <?= htmlspecialchars(ucfirst($sale["status"])) ?>
            </span>
        </div>

        <h5>Invoice Information</h5>

        <table class="table table-bordered">
            <tr>
                <th>Invoice Number</th>
                <td><?= htmlspecialchars($sale["invoice_number"]) ?></td>
            </tr>

            <tr>
                <th>Sale Date</th>
                <td><?= htmlspecialchars($sale["sale_date"]) ?></td>
            </tr>

            <tr>
                <th>Customer</th>
                <td><?= htmlspecialchars($sale["customer_name"] ?? "Walk-in Customer") ?></td>
            </tr>

            <?php if ($sale["customer_name"]): ?>
                <tr>
                    <th>Phone</th>
                    <td><?= htmlspecialchars($sale["phone"] ?? "") ?></td>
                </tr>

                <tr>
                    <th>Email</th>
                    <td><?= htmlspecialchars($sale["email"] ?? "") ?></td>
                </tr>
            <?php endif; ?>
        </table>

        <h5 class="mt-4">Product Information</h5>

        <div class="table-responsive">
            <table class="table table-bordered">

                <thead class="table-dark">
                    <tr>
                        <th>Product</th>
                        <th>Product Code</th>
                        <th>Quantity</th>
                        <th>Unit Price</th>
                        <th>GST Rate</th>
                        <th>Tax Amount</th>
                        <th>Total</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= htmlspecialchars($item["product_name"]) ?></td>
                            <td><?= htmlspecialchars($item["product_code"]) ?></td>
                            <td><?= (int) $item["quantity"] ?></td>
                            <td>₹<?= number_format($item["unit_price"], 2) ?></td>
                            <td><?= number_format($item["gst_rate"], 2) ?>%</td>
                            <td>₹<?= number_format($item["tax_amount"], 2) ?></td>
                            <td>₹<?= number_format($item["total_amount"], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>

            </table>
        </div>

        <div class="row justify-content-end">
            <div class="col-md-5">

                <table class="table table-bordered">
                    <tr>
                        <th>Subtotal</th>
                        <td>₹<?= number_format($sale["subtotal"], 2) ?></td>
                    </tr>

                    <tr>
                        <th>CGST</th>
                        <td>₹<?= number_format($sale["cgst"], 2) ?></td>
                    </tr>

                    <tr>
                        <th>SGST</th>
                        <td>₹<?= number_format($sale["sgst"], 2) ?></td>
                    </tr>

                    <tr>
                        <th>IGST</th>
                        <td>₹<?= number_format($sale["igst"], 2) ?></td>
                    </tr>

                    <tr>
                        <th>Discount</th>
                        <td>₹<?= number_format($sale["discount"], 2) ?></td>
                    </tr>

                    <tr class="table-primary">
                        <th>Grand Total</th>
                        <th>₹<?= number_format($sale["grand_total"], 2) ?></th>
                    </tr>
                </table>

            </div>
        </div>

        <?php if ($sale["status"] === "draft"): ?>

            <div class="d-flex gap-2 mt-3">

                <form method="POST" action="complete_sale.php"
                      onsubmit="return confirm('Are you sure you want to complete this sale? Stock will be reduced.');">

                    <input type="hidden" name="sale_id"
                           value="<?= (int) $sale["id"] ?>">

                    <button type="submit" class="btn btn-success">
                        Complete Sale
                    </button>

                </form>

                <form method="POST" action="cancel_sale.php"
                      onsubmit="return confirm('Are you sure you want to cancel this draft sale?');">

                    <input type="hidden" name="sale_id"
                           value="<?= (int) $sale["id"] ?>">

                    <button type="submit" class="btn btn-danger">
                        Cancel Sale
                    </button>

                </form>

            </div>

        <?php endif; ?>

        <a href="view_sales.php" class="btn btn-secondary mt-3">
            Back to Sales
        </a>

<?php if ($sale["status"] === "completed"): ?>

    <a href="generate_invoice.php?id=<?= (int)$sale["id"] ?>"
       class="btn btn-success"
       target="_blank">

        Download PDF Invoice

    </a>

<?php endif; ?>


    </div>

</div>
        </div>
</body>
</html>
