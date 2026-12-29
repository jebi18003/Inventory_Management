
<?php
session_start();

require_once __DIR__ . "/../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: view_payments.php");
    exit;
}

$payment_id = filter_input(INPUT_POST, "payment_id", FILTER_VALIDATE_INT);

if (!$payment_id) {
    die("Invalid payment ID.");
}

try {

    $stmt = $conn->prepare(
        "DELETE FROM payments WHERE id = :id"
    );

    $stmt->execute([
        "id" => $payment_id
    ]);

    if ($stmt->rowCount() === 0) {
        throw new Exception("Payment not found.");
    }

    header("Location: view_payments.php?deleted=1");
    exit;

} catch (Throwable $e) {

    die("Payment deletion failed: " . htmlspecialchars($e->getMessage()));
}
?>
