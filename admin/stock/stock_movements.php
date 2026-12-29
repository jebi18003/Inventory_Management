
<?php
session_start();

require_once __DIR__ . "/../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

$sql = "SELECT
            sm.id,
            sm.movement_type,
            sm.reference_type,
            sm.reference_id,
            sm.quantity_change,
            sm.note,
            sm.created_at,
            p.product_name,
            p.product_code,
            u.name AS created_by
        FROM stock_movements sm
        INNER JOIN products p ON sm.product_id = p.id
        LEFT JOIN users u ON sm.created_by = u.id
        ORDER BY sm.id DESC";

$stmt = $conn->query($sql);
$movements = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Stock Movements</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">
<div class="d-flex">

    <!-- Sidebar -->
    <?php require_once __DIR__ . "/../../includes/sidebar.php"; ?>
<div class="container mt-5">

    <h3 class="mb-4">Stock Movement History</h3>

    <div class="card shadow">
        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover">

                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>Product</th>
                            <th>Movement Type</th>
                            <th>Reference</th>
                            <th>Quantity Change</th>
                            <th>Note</th>
                            <th>Created By</th>
                            <th>Date</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (count($movements) > 0): ?>

                        <?php foreach ($movements as $index => $movement): ?>

                            <tr>

                                <td><?= $index + 1 ?></td>

                                <td>
                                    <?= htmlspecialchars($movement["product_name"]) ?>
                                    <br>
                                    <small>
                                        <?= htmlspecialchars($movement["product_code"]) ?>
                                    </small>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        ucfirst($movement["movement_type"])
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($movement["reference_type"]) ?>
                                    #<?= (int) $movement["reference_id"] ?>
                                </td>

                                <td class="<?= $movement["quantity_change"] > 0
                                    ? 'text-success' : 'text-danger' ?>">

                                    <?= $movement["quantity_change"] > 0 ? "+" : "" ?>
                                    <?= (int) $movement["quantity_change"] ?>

                                </td>

                                <td>
                                    <?= htmlspecialchars($movement["note"] ?? "-") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($movement["created_by"] ?? "Unknown") ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($movement["created_at"]) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="text-center">
                                No stock movements found.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>
    </div>

    <a href="stock_report.php" class="btn btn-secondary mt-3">
        Back to Stock Report
    </a>

</div>
                    </div>
</body>
</html>
