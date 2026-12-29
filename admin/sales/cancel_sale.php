
<?php
session_start();

require_once __DIR__ . "/../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: view_sales.php");
    exit;
}

$sale_id = filter_input(INPUT_POST, "sale_id", FILTER_VALIDATE_INT);

if (!$sale_id) {
    die("Invalid sale ID.");
}

try {

    $stmt = $conn->prepare(
        "UPDATE sales
         SET status = 'cancelled'
         WHERE id = :id AND status = 'draft'"
    );

    $stmt->execute([
        "id" => $sale_id
    ]);

    if ($stmt->rowCount() === 0) {
        throw new Exception(
            "Sale not found or it is already completed/cancelled."
        );
    }

    header("Location: sale_details.php?id=" . $sale_id . "&cancelled=1");
    exit;

} catch (Throwable $e) {

    die("Cancellation failed: " . htmlspecialchars($e->getMessage()));
}
?>
