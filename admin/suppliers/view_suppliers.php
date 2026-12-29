
<?php
session_start();
require_once __DIR__ . "/../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit();
}

$stmt = $conn->query("SELECT * FROM suppliers ORDER BY id DESC");
$suppliers = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>All Suppliers</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">
<div class="d-flex">

    <!-- Sidebar -->
    <?php require_once __DIR__ . "/../../includes/sidebar.php"; ?>
<div class="container-fluid mt-5">

    <div class="d-flex justify-content-between mb-3">
        <h3>All Suppliers</h3>

        <a href="add_supplier.php" class="btn btn-primary">
            + Add Supplier
        </a>
    </div>

    <div class="card shadow">
        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-striped">

                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Supplier Name</th>
                            <th>Contact Person</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Address</th>
                            <th>GSTIN</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($suppliers): ?>

                        <?php foreach ($suppliers as $supplier): ?>

                            <tr>
                                <td><?= $supplier["id"] ?></td>

                                <td><?= htmlspecialchars($supplier["supplier_name"]) ?></td>

                                <td><?= htmlspecialchars($supplier["contact_person"] ?? "") ?></td>

                                <td><?= htmlspecialchars($supplier["phone"]) ?></td>

                                <td><?= htmlspecialchars($supplier["email"] ?? "") ?></td>

                                <td><?= htmlspecialchars($supplier["address"] ?? "") ?></td>

                                <td><?= htmlspecialchars($supplier["gstin"] ?? "") ?></td>

                                <td>
                                    <a href="edit_supplier.php?id=<?= $supplier["id"] ?>"
                                       class="btn btn-warning btn-sm">
                                        Edit
                                    </a>

                                    <form method="POST" action="delete_supplier.php"
                                          class="d-inline"
                                          onsubmit="return confirm('Delete this supplier?')">

                                        <input type="hidden" name="id"
                                               value="<?= $supplier["id"] ?>">

                                        <button type="submit"
                                                class="btn btn-danger btn-sm">
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="text-center">
                                No suppliers found.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

            <a href="../dashboard.php" class="btn btn-secondary">
                Back to Dashboard
            </a>

        </div>
    </div>

</div>
                    </div>

</body>
</html>
