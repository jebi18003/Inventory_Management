
<?php
session_start();
require_once __DIR__ . "/../../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit();
}

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    die("Invalid supplier ID.");
}

$stmt = $conn->prepare("SELECT * FROM suppliers WHERE id = :id");
$stmt->execute([":id" => $id]);
$supplier = $stmt->fetch();

if (!$supplier) {
    die("Supplier not found.");
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $supplier_name = trim($_POST["supplier_name"] ?? "");
    $contact_person = trim($_POST["contact_person"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $address = trim($_POST["address"] ?? "");
    $gstin = strtoupper(trim($_POST["gstin"] ?? ""));

    if ($supplier_name === "" || !preg_match('/^[0-9]{10}$/', $phone)) {
        $error = "Enter a supplier name and valid 10-digit phone number.";

    } elseif ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Enter a valid email address.";

    } else {

        try {
            $sql = "UPDATE suppliers SET
                    supplier_name = :supplier_name,
                    contact_person = :contact_person,
                    phone = :phone,
                    email = :email,
                    address = :address,
                    gstin = :gstin
                    WHERE id = :id";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ":supplier_name" => $supplier_name,
                ":contact_person" => $contact_person !== "" ? $contact_person : null,
                ":phone" => $phone,
                ":email" => $email !== "" ? $email : null,
                ":address" => $address !== "" ? $address : null,
                ":gstin" => $gstin !== "" ? $gstin : null,
                ":id" => $id
            ]);

            header("Location: view_suppliers.php");
            exit();

        } catch (PDOException $e) {
            $error = "Unable to update supplier. Check the entered details.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Supplier</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">
<div class="d-flex">

    <!-- Sidebar -->
    <?php require_once __DIR__ . "/../../includes/sidebar.php"; ?>
<div class="container mt-5">

    <div class="card shadow mx-auto" style="max-width: 700px;">

        <div class="card-header bg-warning">
            <h4>Edit Supplier</h4>
        </div>

        <div class="card-body">

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <div class="mb-3">
                    <label class="form-label">Supplier Name *</label>
                    <input type="text" name="supplier_name"
                           class="form-control"
                           value="<?= htmlspecialchars($supplier["supplier_name"]) ?>"
                           maxlength="150" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Contact Person</label>
                    <input type="text" name="contact_person"
                           class="form-control"
                           value="<?= htmlspecialchars($supplier["contact_person"] ?? "") ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Phone Number *</label>
                    <input type="tel" name="phone"
                           class="form-control"
                           value="<?= htmlspecialchars($supplier["phone"]) ?>"
                           pattern="[0-9]{10}" maxlength="10" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email"
                           class="form-control"
                           value="<?= htmlspecialchars($supplier["email"] ?? "") ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Address</label>
                    <textarea name="address" class="form-control"
                              rows="3"><?= htmlspecialchars($supplier["address"] ?? "") ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">GSTIN</label>
                    <input type="text" name="gstin"
                           class="form-control"
                           value="<?= htmlspecialchars($supplier["gstin"] ?? "") ?>"
                           maxlength="15">
                </div>

                <button type="submit" class="btn btn-warning">
                    Update Supplier
                </button>

                <a href="view_suppliers.php" class="btn btn-secondary">
                    Cancel
                </a>

            </form>

        </div>
    </div>

</div>
            </div>

</body>
</html>
