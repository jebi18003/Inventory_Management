
<?php
session_start();

require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../vendor/autoload.php";

use Dompdf\Dompdf;
use Dompdf\Options;

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "admin") {
    header("Location: ../../login.php");
    exit;
}

$sale_id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$sale_id) {
    die("Invalid invoice ID.");
}

// Fetch completed sale
$sql = "
    SELECT
        s.*,
        c.customer_name,
        c.phone,
        c.email,
        c.address,
        c.gstin
    FROM sales s
    LEFT JOIN customers c ON s.customer_id = c.id
    WHERE s.id = :id AND s.status = 'completed'
";

$stmt = $conn->prepare($sql);
$stmt->execute([":id" => $sale_id]);
$sale = $stmt->fetch();

if (!$sale) {
    die("Completed sale not found.");
}

// Fetch sale products
$sql = "
    SELECT
        si.*,
        p.product_name,
        p.product_code,
        p.hsn_code,
        p.unit
    FROM sale_items si
    JOIN products p ON si.product_id = p.id
    WHERE si.sale_id = :id
";

$stmt = $conn->prepare($sql);
$stmt->execute([":id" => $sale_id]);
$items = $stmt->fetchAll();

if (!$items) {
    die("No products found for this invoice.");
}

$gst_total = $sale["cgst"] + $sale["sgst"] + $sale["igst"];

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

// Invoice HTML
$html = '
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
    body {
        font-family: DejaVu Sans, sans-serif;
        font-size: 12px;
        color: #333;
    }

    .header {
        text-align: center;
        margin-bottom: 25px;
        border-bottom: 2px solid #333;
        padding-bottom: 12px;
    }

    h1 {
        margin-bottom: 5px;
    }

    .details {
        width: 100%;
        margin-bottom: 25px;
    }

    .details td {
        padding: 5px;
        vertical-align: top;
    }

    table.products {
        width: 100%;
        border-collapse: collapse;
    }

    .products th, .products td {
        border: 1px solid #ccc;
        padding: 8px;
        text-align: left;
    }

    .products th {
        background: #eeeeee;
    }

    .right {
        text-align: right;
    }

    .total {
        width: 45%;
        margin-left: auto;
        margin-top: 20px;
    }

    .total td {
        padding: 6px;
    }

    .grand {
        font-size: 15px;
        font-weight: bold;
        border-top: 2px solid #333;
    }

    .footer {
        text-align: center;
        margin-top: 40px;
    }
</style>
</head>

<body>

<div class="header">
    <h1>INVENTORY MANAGEMENT</h1>
    <h3>SALES INVOICE</h3>
</div>

<table class="details">
<tr>
    <td>
        <strong>Invoice Number:</strong> ' . e($sale["invoice_number"]) . '<br>
        <strong>Invoice Date:</strong> ' . e($sale["sale_date"]) . '
    </td>

    <td>
        <strong>Customer:</strong> ' .
        e($sale["customer_name"] ?? "Walk-in Customer") . '<br>
        <strong>Phone:</strong> ' . e($sale["phone"] ?? "") . '<br>
        <strong>Email:</strong> ' . e($sale["email"] ?? "") . '<br>
        <strong>Address:</strong> ' . e($sale["address"] ?? "") . '<br>
        <strong>GSTIN:</strong> ' . e($sale["gstin"] ?? "") . '
    </td>
</tr>
</table>

<table class="products">
<thead>
<tr>
    <th>S.No</th>
    <th>Product</th>
    <th>HSN</th>
    <th>Qty</th>
    <th>Price</th>
    <th>GST %</th>
    <th>Tax</th>
    <th>Total</th>
</tr>
</thead>
<tbody>';

foreach ($items as $index => $item) {
    $html .= '
    <tr>
        <td>' . ($index + 1) . '</td>
        <td>' . e($item["product_name"]) . '</td>
        <td>' . e($item["hsn_code"]) . '</td>
        <td>' . e($item["quantity"]) . ' ' . e($item["unit"]) . '</td>
        <td>Rs. ' . number_format($item["unit_price"], 2) . '</td>
        <td>' . number_format($item["gst_rate"], 2) . '%</td>
        <td>Rs. ' . number_format($item["tax_amount"], 2) . '</td>
        <td>Rs. ' . number_format($item["total_amount"], 2) . '</td>
    </tr>';
}

$html .= '
</tbody>
</table>

<table class="total">
<tr>
    <td>Subtotal</td>
    <td class="right">Rs. ' . number_format($sale["subtotal"], 2) . '</td>
</tr>
<tr>
    <td>CGST</td>
    <td class="right">Rs. ' . number_format($sale["cgst"], 2) . '</td>
</tr>
<tr>
    <td>SGST</td>
    <td class="right">Rs. ' . number_format($sale["sgst"], 2) . '</td>
</tr>
<tr>
    <td>IGST</td>
    <td class="right">Rs. ' . number_format($sale["igst"], 2) . '</td>
</tr>
<tr>
    <td>Discount</td>
    <td class="right">Rs. ' . number_format($sale["discount"], 2) . '</td>
</tr>
<tr class="grand">
    <td>Grand Total</td>
    <td class="right">Rs. ' . number_format($sale["grand_total"], 2) . '</td>
</tr>
</table>

<div class="footer">
    <p>Thank you for your purchase!</p>
</div>

</body>
</html>';

// Generate PDF
$options = new Options();
$options->set("isRemoteEnabled", false);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper("A4", "portrait");
$dompdf->render();

$dompdf->stream(
    $sale["invoice_number"] . ".pdf",
    ["Attachment" => true]
);

exit;
?>
