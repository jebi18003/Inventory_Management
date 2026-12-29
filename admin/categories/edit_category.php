
<?php
session_start();

require_once __DIR__ . "/../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit();
}

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    die("Invalid category ID.");
}

$stmt = $conn->prepare("SELECT * FROM categories WHERE id = :id");
$stmt->execute([":id" => $id]);

$category = $stmt->fetch();

if (!$category) {
    die("Category not found.");
}

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $category_name = trim($_POST["category_name"] ?? "");
    $description = trim($_POST["description"] ?? "");

    if ($category_name === "") {

        $error = "Category name is required.";

    } else {

        try {

            $sql = "UPDATE categories
                    SET category_name = :category_name,
                        description = :description
                    WHERE id = :id";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ":category_name" => $category_name,
                ":description" => $description,
                ":id" => $id
            ]);

            header("Location: view_categories.php");
            exit();

        } catch (PDOException $e) {

            $error = $e->getCode() == "23000"
                ? "This category name already exists."
                : "Unable to update category.";

        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Category</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">
<div class="d-flex">

    <!-- Sidebar -->
    <?php require_once __DIR__ . "/../../includes/sidebar.php"; ?>
<div class="container mt-5">

    <div class="card shadow mx-auto" style="max-width: 600px;">

        <div class="card-header bg-warning">
            <h4>Edit Category</h4>
        </div>

        <div class="card-body">

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <div class="mb-3">
                    <label class="form-label">Category Name</label>

                    <input type="text"
                           name="category_name"
                           class="form-control"
                           value="<?= htmlspecialchars($category["category_name"]) ?>"
                           maxlength="100"
                           required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Description</label>

                    <textarea name="description"
                              class="form-control"
                              rows="4"><?= htmlspecialchars($category["description"] ?? "") ?></textarea>
                </div>

                <button type="submit" class="btn btn-warning">
                    Update Category
                </button>

                <a href="view_categories.php" class="btn btn-secondary">
                    Cancel
                </a>

            </form>

        </div>
    </div>

</div>
</div>
</body>
</html>
