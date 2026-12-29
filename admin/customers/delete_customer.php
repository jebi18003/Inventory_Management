
<?php
session_start();
require_once __DIR__ . "/../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: view_customers.php");
    exit();
}

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    die("Invalid customer ID.");
}

try {

    $stmt = $conn->prepare("DELETE FROM customers WHERE id = :id");
    $stmt->execute([":id" => $id]);

    header("Location: view_customers.php");
    exit();

} catch (PDOException $e) {

    die("Cannot delete this customer because sales records may be linked to it.");

}
