
<?php
session_start();
require_once __DIR__ . "/../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit();
}

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    die("Invalid customer ID.");
}

$stmt = $conn->prepare("SELECT * FROM customers WHERE id = :id");
$stmt->execute([":id" => $id]);
$customer = $stmt->fetch();

if (!$customer) {
    die("Customer not found.");
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $customer_name = trim($_POST["customer_name"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $address = trim($_POST["address"] ?? "");
    $gstin = strtoupper(trim($_POST["gstin"] ?? ""));

    if ($customer_name === "") {
        $error = "Customer name is required.";

    } elseif ($phone !== "" && !preg_match('/^[0-9]{10}$/', $phone)) {
        $error = "Enter a valid 10-digit phone number.";

    } elseif ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Enter a valid email address.";

    } else {

        $sql = "UPDATE customers SET
                customer_name = :customer_name,
                phone = :phone,
                email = :email,
                address = :address,
                gstin = :gstin
                WHERE id = :id";

        $stmt = $conn->prepare($sql);

        $stmt->execute([
            ":customer_name" => $customer_name,
            ":phone" => $phone !== "" ? $phone : null,
            ":email" => $email !== "" ? $email : null,
            ":address" => $address !== "" ? $address : null,
            ":gstin" => $gstin !== "" ? $gstin : null,
            ":id" => $id
        ]);

        header("Location: view_customers.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Customer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">
<div class="d-flex">

    <!-- Sidebar -->
    <?php require_once __DIR__ . "/../../includes/sidebar.php"; ?>
<div class="container mt-5">

    <div class="card shadow mx-auto" style="max-width:650px;">

        <div class="card-header bg-warning">
            <h4>Edit Customer</h4>
        </div>

        <div class="card-body">

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <div class="mb-3">
                    <label class="form-label">Customer Name *</label>
                    <input type="text" name="customer_name"
                           class="form-control"
                           value="<?= htmlspecialchars($customer["customer_name"]) ?>"
                           required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Phone Number</label>
                    <input type="tel" name="phone"
                           class="form-control"
                           value="<?= htmlspecialchars($customer["phone"] ?? "") ?>"
                           maxlength="10" pattern="[0-9]{10}">
                </div>

                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email"
                           class="form-control"
                           value="<?= htmlspecialchars($customer["email"] ?? "") ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Address</label>
                    <textarea name="address" class="form-control"
                              rows="3"><?= htmlspecialchars($customer["address"] ?? "") ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">GSTIN</label>
                    <input type="text" name="gstin"
                           class="form-control"
                           value="<?= htmlspecialchars($customer["gstin"] ?? "") ?>"
                           maxlength="15">
                </div>

                <button type="submit" class="btn btn-warning">
                    Update Customer
                </button>

                <a href="view_customers.php" class="btn btn-secondary">
                    Cancel
                </a>

            </form>

        </div>
    </div>
</div>
            </div>
</body>
</html>
