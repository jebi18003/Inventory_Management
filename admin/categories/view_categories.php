
<?php
session_start();

require_once __DIR__ . "/../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit();
}

$sql = "SELECT * FROM categories ORDER BY id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute();

$categories = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Categories</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">
<div class="d-flex">

    <!-- Sidebar -->
    <?php require_once __DIR__ . "/../../includes/sidebar.php"; ?>
<div class="container mt-5">

    <div class="d-flex justify-content-between mb-3">

        <h3>All Categories</h3>

        <a href="add_category.php" class="btn btn-primary">
            + Add Category
        </a>

    </div>

    <div class="card shadow">

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-striped">

                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Category Name</th>
                            <th>Description</th>
                            <th>Created Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($categories): ?>

                        <?php foreach ($categories as $category): ?>

                            <tr>

                                <td><?= $category["id"] ?></td>

                                <td>
                                    <?= htmlspecialchars($category["category_name"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($category["description"] ?? "") ?>
                                </td>

                                <td><?= $category["created_at"] ?></td>

                                <td>

                                    <a href="edit_category.php?id=<?= $category["id"] ?>"
                                       class="btn btn-warning btn-sm">
                                        Edit
                                    </a>

                                    <a href="delete_category.php?id=<?= $category["id"] ?>"
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Are you sure you want to delete this category?')">
                                        Delete
                                    </a>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="text-center">
                                No categories found.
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
