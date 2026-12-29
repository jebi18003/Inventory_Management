
<?php
session_start();

require_once __DIR__ . "/../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

// Get purchase ID
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id) {
    die("Invalid purchase ID.");
}

// Fetch purchase and supplier details
$sql = "SELECT p.*, s.supplier_name, s.contact_person,
               s.phone, s.email, s.address
        FROM purchases p
        INNER JOIN suppliers s ON p.supplier_id = s.id
        WHERE p.id = :id";

$stmt = $conn->prepare($sql);
$stmt->execute([":id" => $id]);

$purchase = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$purchase) {
    die("Purchase not found.");
}

// Fetch purchased products
$item_sql = "SELECT pi.*, pr.product_name, pr.product_code, pr.unit
             FROM purchase_items pi
             INNER JOIN products pr ON pi.product_id = pr.id
             WHERE pi.purchase_id = :id";

$item_stmt = $conn->prepare($item_sql);
$item_stmt->execute([":id" => $id]);

$items = $item_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Purchase Details</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">
<div class="d-flex">

    <!-- Sidebar -->
    <?php require_once __DIR__ . "/../../includes/sidebar.php"; ?>
<div class="container mt-4">

    <div class="d-flex justify-content-between mb-4">
        <h2>Purchase Details</h2>

        <a href="view_purchases.php" class="btn btn-secondary">
            Back to Purchases
        </a>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-body">

            <h5>Purchase Information</h5>

            <p>
                <strong>Purchase Number:</strong>
                <?= htmlspecialchars($purchase["purchase_number"]) ?>
            </p>

            <p>
                <strong>Purchase Date:</strong>
                <?= htmlspecialchars($purchase["purchase_date"]) ?>
            </p>

            <p>
                <strong>Status:</strong>
                <?= htmlspecialchars(ucfirst($purchase["status"])) ?>
            </p>

            <hr>

            <h5>Supplier Information</h5>

            <p>
                <strong>Name:</strong>
                <?= htmlspecialchars($purchase["supplier_name"]) ?>
            </p>

            <p>
                <strong>Contact Person:</strong>
                <?= htmlspecialchars($purchase["contact_person"] ?? "-") ?>
            </p>

            <p>
                <strong>Phone:</strong>
                <?= htmlspecialchars($purchase["phone"] ?? "-") ?>
            </p>

            <p>
                <strong>Email:</strong>
                <?= htmlspecialchars($purchase["email"] ?? "-") ?>
            </p>

            <p>
                <strong>Address:</strong>
                <?= htmlspecialchars($purchase["address"] ?? "-") ?>
            </p>

        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-body">

            <h5>Purchased Products</h5>

            <div class="table-responsive">

                <table class="table table-bordered table-striped">

                    <thead class="table-dark">
                        <tr>
                            <th>Product</th>
                            <th>Product Code</th>
                            <th>Quantity</th>
                            <th>Unit</th>
                            <th>Unit Price</th>
                            <th>GST</th>
                            <th>Tax Amount</th>
                            <th>Total</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($items as $item): ?>

                        <tr>
                            <td>
                                <?= htmlspecialchars($item["product_name"]) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($item["product_code"]) ?>
                            </td>

                            <td><?= $item["quantity"] ?></td>

                            <td><?= htmlspecialchars($item["unit"]) ?></td>

                            <td>
                                ₹<?= number_format($item["unit_price"], 2) ?>
                            </td>

                            <td><?= $item["gst_rate"] ?>%</td>

                            <td>
                                ₹<?= number_format($item["tax_amount"], 2) ?>
                            </td>

                            <td>
                                ₹<?= number_format($item["total_amount"], 2) ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-body">

            <h5>Purchase Summary</h5>

            <p>
                Subtotal:
                ₹<?= number_format($purchase["subtotal"], 2) ?>
            </p>

            <p>
                CGST:
                ₹<?= number_format($purchase["cgst"], 2) ?>
            </p>

            <p>
                SGST:
                ₹<?= number_format($purchase["sgst"], 2) ?>
            </p>

            <p>
                IGST:
                ₹<?= number_format($purchase["igst"], 2) ?>
            </p>

            <hr>

            <h4 class="text-primary">
                Grand Total:
                ₹<?= number_format($purchase["grand_total"], 2) ?>
            </h4>

        </div>
    </div>

    <?php if ($purchase["status"] === "draft"): ?>

        <form method="POST" action="receive_purchase.php"
              onsubmit="return confirm('Are you sure you received this purchase?');">

            <input type="hidden" name="id" value="<?= $purchase["id"] ?>">

            <button type="submit" class="btn btn-success">
                Receive Purchase
            </button>

        </form>

    <?php elseif ($purchase["status"] === "received"): ?>

        <div class="alert alert-success">
            This purchase has already been received.
        </div>

    <?php endif; ?>

</div>
    </div>

</body>
</html>
