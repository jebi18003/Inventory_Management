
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

    $supplier_name = trim($_POST["supplier_name"] ?? "");
    $contact_person = trim($_POST["contact_person"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $address = trim($_POST["address"] ?? "");
    $gstin = strtoupper(trim($_POST["gstin"] ?? ""));

    if ($supplier_name === "" || $phone === "") {
        $error = "Supplier name and phone are required.";

    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $error = "Enter a valid 10-digit phone number.";

    } elseif ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Enter a valid email address.";

    } else {

        try {
            $sql = "INSERT INTO suppliers
                    (supplier_name, contact_person, phone, email, address, gstin)
                    VALUES
                    (:supplier_name, :contact_person, :phone, :email, :address, :gstin)";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ":supplier_name" => $supplier_name,
                ":contact_person" => $contact_person,
                ":phone" => $phone,
                ":email" => $email !== "" ? $email : null,
                ":address" => $address !== "" ? $address : null,
                ":gstin" => $gstin !== "" ? $gstin : null
            ]);

            $success = "Supplier added successfully!";

        } catch (PDOException $e) {
            $error = "Unable to add supplier. Please check the details.";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Add Supplier</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
</head>

<body class="bg-light">
<div class="d-flex">

    <!-- Sidebar -->
    <?php require_once __DIR__ . "/../../includes/sidebar.php"; ?>
<div class="container mt-5">

    <div class="card shadow mx-auto" style="max-width: 700px;">

        <div class="card-header bg-primary text-white">
            <h4>Add New Supplier</h4>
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
                    <label class="form-label">Supplier Name *</label>
                    <input type="text" name="supplier_name"
                           class="form-control" maxlength="150" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Contact Person</label>
                    <input type="text" name="contact_person"
                           class="form-control" maxlength="100">
                </div>

                <div class="mb-3">
                    <label class="form-label">Phone Number *</label>
                    <input type="tel" name="phone"
                           class="form-control" maxlength="10"
                           pattern="[0-9]{10}" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email"
                           class="form-control" maxlength="150">
                </div>

                <div class="mb-3">
                    <label class="form-label">Address</label>
                    <textarea name="address"
                              class="form-control" rows="3"></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">GSTIN</label>
                    <input type="text" name="gstin"
                           class="form-control" maxlength="15">
                </div>

                <div class="mb-3">
                    <label class="form-label">State</label>
                    <input type="text" name="state" class="form-control"
                        placeholder="Enter state">
                </div>


                <button type="submit" class="btn btn-primary">
                    Save Supplier
                </button>

                <a href="view_suppliers.php" class="btn btn-secondary">
                    View Suppliers
                </a>

            </form>

        </div>
    </div>
</div>
            </div>
</body>
</html>
