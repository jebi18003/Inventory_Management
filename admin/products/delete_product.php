
<?php
session_start();

require_once __DIR__ . "/../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: view_products.php");
    exit;
}

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if (!$id) {
    header("Location: view_products.php");
    exit;
}

$sql = "UPDATE products SET status = 'inactive' WHERE id = :id";

$stmt = $conn->prepare($sql);
$stmt->execute([":id" => $id]);

header("Location: view_products.php");
exit;
