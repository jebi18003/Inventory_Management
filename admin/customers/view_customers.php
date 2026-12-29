
<?php
session_start();
require_once __DIR__ . "/../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit();
}

$stmt = $conn->query("SELECT * FROM customers ORDER BY id DESC");
$customers = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>All Customers</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">
<div class="d-flex">

    <!-- Sidebar -->
    <?php require_once __DIR__ . "/../../includes/sidebar.php"; ?>
<div class="container-fluid mt-5">

    <div class="d-flex justify-content-between mb-3">
        <h3>All Customers</h3>

        <a href="add_customer.php" class="btn btn-primary">
            + Add Customer
        </a>
    </div>

    <div class="card shadow">
        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-striped">

                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Customer Name</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Address</th>
                            <th>GSTIN</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($customers): ?>

                        <?php foreach ($customers as $customer): ?>

                            <tr>
                                <td><?= $customer["id"] ?></td>

                                <td><?= htmlspecialchars($customer["customer_name"]) ?></td>

                                <td><?= htmlspecialchars($customer["phone"] ?? "") ?></td>

                                <td><?= htmlspecialchars($customer["email"] ?? "") ?></td>

                                <td><?= htmlspecialchars($customer["address"] ?? "") ?></td>

                                <td><?= htmlspecialchars($customer["gstin"] ?? "") ?></td>

                                <td>
                                    <a href="edit_customer.php?id=<?= $customer["id"] ?>"
                                       class="btn btn-warning btn-sm">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          action="delete_customer.php"
                                          class="d-inline"
                                          onsubmit="return confirm('Delete this customer?')">

                                        <input type="hidden" name="id"
                                               value="<?= $customer["id"] ?>">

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
                            <td colspan="7" class="text-center">
                                No customers found.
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
