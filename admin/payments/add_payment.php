
<?php
session_start();

require_once __DIR__ . "/../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

$error = "";
$success = "";

// Get completed sales
$salesStmt = $conn->query(
    "SELECT id, invoice_number, grand_total
     FROM sales
     WHERE status = 'completed'
     ORDER BY id DESC"
);
$sales = $salesStmt->fetchAll();

// Get received purchases
$purchaseStmt = $conn->query(
    "SELECT id, purchase_number, grand_total
     FROM purchases
     WHERE status = 'received'
     ORDER BY id DESC"
);
$purchases = $purchaseStmt->fetchAll();

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $payment_type = $_POST["payment_type"] ?? "";
    $reference_id = (int) ($_POST["reference_id"] ?? 0);
    $payment_date = $_POST["payment_date"] ?? "";
    $amount = (float) ($_POST["amount"] ?? 0);
    $payment_method = $_POST["payment_method"] ?? "";
    $reference_number = trim($_POST["reference_number"] ?? "");
    $notes = trim($_POST["notes"] ?? "");

    try {

        if (!in_array($payment_type, ["sale", "purchase"], true)) {
            throw new Exception("Invalid payment type.");
        }

        if ($reference_id <= 0 || $amount <= 0 || !$payment_date) {
            throw new Exception("Please enter valid payment details.");
        }

        $allowedMethods = [
            "cash", "upi", "bank_transfer", "card", "cheque"
        ];

        if (!in_array($payment_method, $allowedMethods, true)) {
            throw new Exception("Please select a valid payment method.");
        }

        $conn->beginTransaction();

        // Get the related sale or purchase and lock it
        if ($payment_type === "sale") {

            $stmt = $conn->prepare(
                "SELECT id, grand_total
                 FROM sales
                 WHERE id = :id AND status = 'completed'
                 FOR UPDATE"
            );

        } else {

            $stmt = $conn->prepare(
                "SELECT id, grand_total
                 FROM purchases
                 WHERE id = :id AND status = 'received'
                 FOR UPDATE"
            );
        }

        $stmt->execute(["id" => $reference_id]);
        $record = $stmt->fetch();

        if (!$record) {
            throw new Exception("Sale or purchase not found.");
        }

        // Calculate existing payments
        if ($payment_type === "sale") {

            $sumStmt = $conn->prepare(
                "SELECT COALESCE(SUM(amount), 0)
                 FROM payments
                 WHERE sale_id = :id"
            );

        } else {

            $sumStmt = $conn->prepare(
                "SELECT COALESCE(SUM(amount), 0)
                 FROM payments
                 WHERE purchase_id = :id"
            );
        }

        $sumStmt->execute(["id" => $reference_id]);
        $paidAmount = (float) $sumStmt->fetchColumn();

        $balance = (float) $record["grand_total"] - $paidAmount;

        if ($amount > $balance) {
            throw new Exception(
                "Payment exceeds the pending balance of ₹" .
                number_format($balance, 2)
            );
        }

        // Insert payment
        $sql = "INSERT INTO payments
                (sale_id, purchase_id, payment_date,
                 amount, payment_method, reference_number,
                 notes, received_by)
                VALUES
                (:sale_id, :purchase_id, :payment_date,
                 :amount, :method, :reference,
                 :notes, :user_id)";

        $insertStmt = $conn->prepare($sql);

        $insertStmt->execute([
            "sale_id" => $payment_type === "sale" ? $reference_id : null,
            "purchase_id" => $payment_type === "purchase" ? $reference_id : null,
            "payment_date" => $payment_date,
            "amount" => $amount,
            "method" => $payment_method,
            "reference" => $reference_number ?: null,
            "notes" => $notes ?: null,
            "user_id" => $_SESSION["user_id"]
        ]);

        $conn->commit();

        $success = "Payment recorded successfully!";

    } catch (Throwable $e) {

        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        $error = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Payment</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">
<div class="d-flex">

    <!-- Sidebar -->
    <?php require_once __DIR__ . "/../../includes/sidebar.php"; ?>
<div class="container mt-5">

    <div class="card shadow p-4">

        <h3 class="mb-4">Add Payment</h3>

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
                <label class="form-label">Payment Type</label>

                <select name="payment_type" class="form-select" required>
                    <option value="">Select Type</option>
                    <option value="sale">Customer Payment (Sale)</option>
                    <option value="purchase">Supplier Payment (Purchase)</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">
                    Select Sale or Purchase
                </label>

                <select name="reference_id" class="form-select" required>
                    <option value="">Select Invoice</option>

                    <optgroup label="Completed Sales">
                        <?php foreach ($sales as $sale): ?>
                            <option value="<?= $sale["id"] ?>">
                                <?= htmlspecialchars($sale["invoice_number"]) ?>
                                - ₹<?= number_format($sale["grand_total"], 2) ?>
                            </option>
                        <?php endforeach; ?>
                    </optgroup>

                    <optgroup label="Received Purchases">
                        <?php foreach ($purchases as $purchase): ?>
                            <option value="<?= $purchase["id"] ?>">
                                <?= htmlspecialchars($purchase["purchase_number"]) ?>
                                - ₹<?= number_format($purchase["grand_total"], 2) ?>
                            </option>
                        <?php endforeach; ?>
                    </optgroup>

                </select>

                <small class="text-muted">
                    Choose an invoice matching the payment type.
                </small>
            </div>

            <div class="mb-3">
                <label class="form-label">Payment Date</label>

                <input type="date" name="payment_date"
                       class="form-control"
                       value="<?= date('Y-m-d') ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Amount (₹)</label>

                <input type="number" name="amount"
                       class="form-control"
                       min="0.01" step="0.01" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Payment Method</label>

                <select name="payment_method" class="form-select" required>
                    <option value="">Select Method</option>
                    <option value="cash">Cash</option>
                    <option value="upi">UPI</option>
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="card">Card</option>
                    <option value="cheque">Cheque</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Reference Number</label>

                <input type="text" name="reference_number"
                       class="form-control"
                       placeholder="Optional transaction reference">
            </div>

            <div class="mb-3">
                <label class="form-label">Notes</label>

                <textarea name="notes" class="form-control"
                          rows="3"></textarea>
            </div>

            <button type="submit" class="btn btn-primary">
                Save Payment
            </button>

            <a href="view_payments.php" class="btn btn-secondary">
                View Payments
            </a>

        </form>

    </div>

</div>
                        </div>
</body>
</html>
