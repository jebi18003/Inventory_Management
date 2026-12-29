
<?php
session_start();

require_once __DIR__ . "/../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

$sql = "SELECT
            p.id,
            p.purchase_number,
            p.purchase_date,
            p.subtotal,
            p.cgst,
            p.sgst,
            p.igst,
            p.grand_total,
            p.status,
            s.supplier_name
        FROM purchases p
        INNER JOIN suppliers s ON p.supplier_id = s.id
        ORDER BY p.id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute();

$purchases = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Purchases</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">
<div class="d-flex">

    <!-- Sidebar -->
    <?php require_once __DIR__ . "/../../includes/sidebar.php"; ?>
<div class="container-fluid mt-4">

    <h2 class="mb-4">Purchase Management</h2>

    <a href="add_purchase.php" class="btn btn-primary mb-3">
        + Add New Purchase
    </a>

    <div class="table-responsive">

        <table class="table table-bordered table-striped bg-white">

            <thead class="table-dark">
                <tr>
                    <th>ID</th>
                    <th>Purchase Number</th>
                    <th>Supplier</th>
                    <th>Date</th>
                    <th>Subtotal</th>
                    <th>CGST</th>
                    <th>SGST</th>
                    <th>IGST</th>
                    <th>Grand Total</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

            <?php if (count($purchases) > 0): ?>

                <?php foreach ($purchases as $purchase): ?>

                    <tr>

                        <td><?= $purchase["id"] ?></td>

                        <td>
                            <?= htmlspecialchars($purchase["purchase_number"]) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($purchase["supplier_name"]) ?>
                        </td>

                        <td><?= htmlspecialchars($purchase["purchase_date"]) ?></td>

                        <td>₹<?= number_format($purchase["subtotal"], 2) ?></td>

                        <td>₹<?= number_format($purchase["cgst"], 2) ?></td>

                        <td>₹<?= number_format($purchase["sgst"], 2) ?></td>

                        <td>₹<?= number_format($purchase["igst"], 2) ?></td>

                        <td>
                            <strong>
                                ₹<?= number_format($purchase["grand_total"], 2) ?>
                            </strong>
                        </td>

                        <td>
                            <?php if ($purchase["status"] === "received"): ?>
                                <span class="badge bg-success">Received</span>
                            <?php elseif ($purchase["status"] === "cancelled"): ?>
                                <span class="badge bg-danger">Cancelled</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">Draft</span>
                            <?php endif; ?>
                        </td>

                        <td>
                            <a href="purchase_details.php?id=<?= $purchase["id"] ?>"
                               class="btn btn-sm btn-info">
                                View
                            </a>
                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php else: ?>

                <tr>
                    <td colspan="11" class="text-center">
                        No purchases found.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>
            </div>

</body>
</html>
