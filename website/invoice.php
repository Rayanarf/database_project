<?php
$title = "Invoice";
$page = "search";
include("header.php");

if (isset($_GET["idInvoice"])) {
    $id = $_GET["idInvoice"];
} else {
    $id = "";
}

if (!is_string($id) || !ctype_digit($id) || (int) $id < 1) {
    echo '<div class="message error">Please choose a valid invoice. <a href="search.php">Go back</a></div>';
    include("footer.php");
    exit;
}

$id = (int) $id;

try {
    $con = mysqli_connect("localhost", "root", "", "garage");

    // 1. Get the invoice, customer, vehicle, and totals.
    $sql = "SELECT Invoice.invoiceNo, Invoice.invoiceDate,
                   Invoice.discountPct, Invoice.vatRate,
                   Customer.idCustomer, Customer.firstNameCustomer,
                   Customer.lastNameCustomer, Customer.phone, Customer.address,
                   Vehicle.make, Vehicle.model, Vehicle.modelYear, Vehicle.plate,
                   Category.label,
                   invoice_totals.subtotal, invoice_totals.afterDiscount,
                   invoice_totals.totalDue
            FROM Invoice, Vehicle, Customer, Category, invoice_totals
            WHERE Invoice.idVehicle = Vehicle.idVehicle
              AND Vehicle.idCustomer = Customer.idCustomer
              AND Customer.idCategory = Category.idCategory
              AND Invoice.idInvoice = invoice_totals.idInvoice
              AND Invoice.idInvoice = $id";

    $result = mysqli_query($con, $sql);
    $invoice = mysqli_fetch_assoc($result);

    if ($invoice === null) {
        echo '<div class="message error">Sorry, there is no invoice with ID ' . $id
            . '. <a href="search.php">Search again</a></div>';
        mysqli_close($con);
        include("footer.php");
        exit;
    }

    // 2. Get the labour lines for this invoice.
    $sql = "SELECT Service.nameService, Mechanic.firstNameMechanic,
                   Mechanic.lastNameMechanic, Labour_line.hours, Labour_line.rateCharged
            FROM Labour_line, Service, Mechanic
            WHERE Labour_line.idService = Service.idService
              AND Labour_line.idMechanic = Mechanic.idMechanic
              AND Labour_line.idInvoice = $id
            ORDER BY Labour_line.lineNo";

    $labourResult = mysqli_query($con, $sql);

    // 3. Get the parts lines for this invoice.
    $sql = "SELECT Part.namePart, Part_line.quantity, Part_line.priceCharged
            FROM Part_line, Part
            WHERE Part_line.idPart = Part.idPart
              AND Part_line.idInvoice = $id
            ORDER BY Part_line.PartLineNo";

    $partsResult = mysqli_query($con, $sql);

} catch (mysqli_sql_exception $error) {
    echo '<div class="message error">Could not load the invoice. Please try again later. <a href="search.php">Go back</a></div>';
    include("footer.php");
    exit;
}

$customerName = $invoice["firstNameCustomer"] . " " . $invoice["lastNameCustomer"];
$vehicle = trim($invoice["make"] . " " . $invoice["model"] . " " . $invoice["modelYear"]);

echo '<h1>Fast Fix Garage – Invoice</h1>';
echo '<p>Al Khuwair Industrial Street, Muscat · Phone: 24 123 456 · Email: info@fastfix.example</p>';

echo '<div class="panel">';
echo '<p><strong>Invoice#</strong> ' . htmlspecialchars($invoice["invoiceNo"])
    . ' | <strong>Date:</strong> ' . date("d/m/Y", strtotime($invoice["invoiceDate"])) . '</p>';
echo '<p><strong>Customer:</strong> ' . htmlspecialchars($customerName)
    . ' (ID ' . (int) $invoice["idCustomer"] . ')</p>';
echo '<p><strong>Phone:</strong> ' . (int) $invoice["phone"]
    . ' | <strong>Address:</strong> ' . htmlspecialchars((string) $invoice["address"]) . '</p>';
echo '<p><strong>Vehicle:</strong> ' . htmlspecialchars($vehicle)
    . ' | <strong>Plate:</strong> ' . htmlspecialchars($invoice["plate"]) . '</p>';
echo '<p><strong>Current loyalty category:</strong> '
    . htmlspecialchars($invoice["label"]) . '</p>';
echo '</div>';

// Labour table.
echo '<h2>Labour</h2>';
echo '<table class="data">
    <thead><tr>
        <th>Service</th>
        <th>Mechanic</th>
        <th class="amount">Hours</th>
        <th class="amount">Hourly Rate (OMR)</th>
        <th class="amount">Amount (OMR)</th>
    </tr></thead>
    <tbody>';

$labourTotal = 0;

while ($row = mysqli_fetch_assoc($labourResult)) {
    $amount = $row["hours"] * $row["rateCharged"];
    $labourTotal += $amount;
    $mechanic = $row["firstNameMechanic"] . " " . $row["lastNameMechanic"];

    echo '<tr>';
    echo '<td>' . htmlspecialchars($row["nameService"]) . '</td>';
    echo '<td>' . htmlspecialchars($mechanic) . '</td>';
    echo '<td class="amount">' . (float) $row["hours"] . '</td>';
    echo '<td class="amount">' . number_format($row["rateCharged"], 3) . '</td>';
    echo '<td class="amount">' . number_format($amount, 3) . '</td>';
    echo '</tr>';
}

echo '</tbody><tfoot><tr><th colspan="4">Labour Total</th>';
echo '<td class="amount">' . number_format($labourTotal, 3) . '</td></tr></tfoot>';
echo '</table>';

// Parts table.
echo '<h2>Parts</h2>';
echo '<table class="data">
    <thead><tr>
        <th>Part</th>
        <th class="amount">Quantity</th>
        <th class="amount">Unit Price (OMR)</th>
        <th class="amount">Amount (OMR)</th>
    </tr></thead>
    <tbody>';

$partsTotal = 0;

while ($row = mysqli_fetch_assoc($partsResult)) {
    $amount = $row["quantity"] * $row["priceCharged"];
    $partsTotal += $amount;

    echo '<tr>';
    echo '<td>' . htmlspecialchars($row["namePart"]) . '</td>';
    echo '<td class="amount">' . (int) $row["quantity"] . '</td>';
    echo '<td class="amount">' . number_format($row["priceCharged"], 3) . '</td>';
    echo '<td class="amount">' . number_format($amount, 3) . '</td>';
    echo '</tr>';
}

echo '</tbody><tfoot><tr><th colspan="3">Parts Total</th>';
echo '<td class="amount">' . number_format($partsTotal, 3) . '</td></tr></tfoot>';
echo '</table>';

// Use the same totals that list.php displays.
$subtotal = round((float) $invoice["subtotal"], 3);
$afterDiscount = (float) $invoice["afterDiscount"];
$totalDue = (float) $invoice["totalDue"];

$discountAmount = $subtotal - $afterDiscount;
$vatAmount = $totalDue - $afterDiscount;

echo '<h2>Invoice Summary</h2>';
echo '<table class="data">';
echo '<thead><tr><th>Description</th><th class="amount">Amount (OMR)</th></tr></thead>';
echo '<tbody>';
echo '<tr><th>Total Before Discount</th><td class="amount">'
    . number_format($subtotal, 3) . '</td></tr>';
echo '<tr><th>Discount (' . (float) $invoice["discountPct"] . '%)</th><td class="amount">('
    . number_format($discountAmount, 3) . ')</td></tr>';
echo '<tr><th>Total After Discount</th><td class="amount">'
    . number_format($afterDiscount, 3) . '</td></tr>';
echo '<tr><th>VAT (' . (float) $invoice["vatRate"] . '%)</th><td class="amount">'
    . number_format($vatAmount, 3) . '</td></tr>';
echo '<tr class="total-due"><th>TOTAL DUE (OMR)</th><td class="amount">'
    . number_format($totalDue, 3) . '</td></tr>';
echo '</tbody></table>';

echo '<a href="./list.php?customerid=' . (int) $invoice["idCustomer"]
    . '">Back to customer invoices</a>';

mysqli_close($con);

include("footer.php");
?>