
<?php
session_start();

require_once __DIR__ . "/../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit();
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

            $sql = "INSERT INTO categories
                    (category_name, description)
                    VALUES (:category_name, :description)";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ":category_name" => $category_name,
                ":description" => $description
            ]);

            $success = "Category added successfully!";

        } catch (PDOException $e) {

            if ($e->getCode() == "23000") {
                $error = "This category already exists.";
            } else {
                $error = "Unable to add category.";
            }

        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Category</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">
<div class="d-flex">

    <!-- Sidebar -->
    <?php require_once __DIR__ . "/../../includes/sidebar.php"; ?>
<div class="container mt-5">

    <div class="card shadow mx-auto" style="max-width: 600px;">

        <div class="card-header bg-primary text-white">
            <h4>Add New Category</h4>
        </div>

        <div class="card-body">

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <div class="mb-3">
                    <label class="form-label">Category Name</label>

                    <input type="text"
                           name="category_name"
                           class="form-control"
                           maxlength="100"
                           required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Description</label>

                    <textarea name="description"
                              class="form-control"
                              rows="4"></textarea>
                </div>

                <button type="submit" class="btn btn-primary">
                    Add Category
                </button>

                <a href="view_categories.php"
                   class="btn btn-secondary">
                    View Categories
                </a>

            </form>

        </div>
    </div>

</div>
            </div>

</body>
</html>
