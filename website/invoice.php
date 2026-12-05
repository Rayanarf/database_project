<?php

include("header.html");

if (isset($_GET["idInvoice"])) {
    $id = $_GET["idInvoice"];
} else {
    $id = "";
}

if (!is_string($id) || !ctype_digit($id) || (int) $id < 1) {
    die('Please choose a valid invoice. <a href="./invoice.html">Go back</a>');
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
        die('<p>No invoice found with ID ' . $id
            . '. <a href="./invoice.html">Search again</a></p>');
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

} catch (mysqli_sql_exception) {
    die('Could not load the invoice. <a href="./invoice.html">Go back</a>');
}

$customerName = $invoice["firstNameCustomer"] . " " . $invoice["lastNameCustomer"];
$vehicle = trim($invoice["make"] . " " . $invoice["model"] . " " . $invoice["modelYear"]);

echo '<main class="container py-4">';
echo '<h1 class="h3">Invoice ' . htmlspecialchars($invoice["invoiceNo"]) . '</h1>';
echo '<p>Fast Fix Garage · Al Khuwair Industrial Street, Muscat · 24 123 456</p>';

echo '<div class="border rounded p-3 mb-4">';
echo '<p class="mb-1"><strong>Date:</strong> ' . htmlspecialchars($invoice["invoiceDate"]) . '</p>';
echo '<p class="mb-1"><strong>Customer:</strong> ' . htmlspecialchars($customerName)
    . ' (ID ' . (int) $invoice["idCustomer"] . ')</p>';
echo '<p class="mb-1"><strong>Phone:</strong> ' . (int) $invoice["phone"]
    . ' | <strong>Address:</strong> ' . htmlspecialchars((string) $invoice["address"]) . '</p>';
echo '<p class="mb-1"><strong>Vehicle:</strong> ' . htmlspecialchars($vehicle)
    . ' | <strong>Plate:</strong> ' . htmlspecialchars($invoice["plate"]) . '</p>';
echo '<p class="mb-0"><strong>Current loyalty category:</strong> '
    . htmlspecialchars($invoice["label"]) . '</p>';
echo '</div>';

// Labour table.
echo '<h2 class="h5">Labour</h2>';
echo '<div class="table-responsive"><table class="table table-bordered">
    <thead><tr>
        <th>Service</th>
        <th>Mechanic</th>
        <th class="text-end">Hours</th>
        <th class="text-end">Hourly Rate (OMR)</th>
        <th class="text-end">Amount (OMR)</th>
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
    echo '<td class="text-end">' . $row["hours"] . '</td>';
    echo '<td class="text-end">' . number_format($row["rateCharged"], 3) . '</td>';
    echo '<td class="text-end">' . number_format($amount, 3) . '</td>';
    echo '</tr>';
}

echo '</tbody><tfoot><tr><th colspan="4">Labour Total</th>';
echo '<td class="text-end">' . number_format($labourTotal, 3) . '</td></tr></tfoot>';
echo '</table></div>';

// Parts table.
echo '<h2 class="h5">Parts</h2>';
echo '<div class="table-responsive"><table class="table table-bordered">
    <thead><tr>
        <th>Part</th>
        <th class="text-end">Quantity</th>
        <th class="text-end">Unit Price (OMR)</th>
        <th class="text-end">Amount (OMR)</th>
    </tr></thead>
    <tbody>';

$partsTotal = 0;

while ($row = mysqli_fetch_assoc($partsResult)) {
    $amount = $row["quantity"] * $row["priceCharged"];
    $partsTotal += $amount;

    echo '<tr>';
    echo '<td>' . htmlspecialchars($row["namePart"]) . '</td>';
    echo '<td class="text-end">' . (int) $row["quantity"] . '</td>';
    echo '<td class="text-end">' . number_format($row["priceCharged"], 3) . '</td>';
    echo '<td class="text-end">' . number_format($amount, 3) . '</td>';
    echo '</tr>';
}

echo '</tbody><tfoot><tr><th colspan="3">Parts Total</th>';
echo '<td class="text-end">' . number_format($partsTotal, 3) . '</td></tr></tfoot>';
echo '</table></div>';

// Use the same totals that list.php displays.
$subtotal = round((float) $invoice["subtotal"], 3);
$afterDiscount = (float) $invoice["afterDiscount"];
$totalDue = (float) $invoice["totalDue"];

$discountAmount = $subtotal - $afterDiscount;
$vatAmount = $totalDue - $afterDiscount;

echo '<h2 class="h5">Invoice Summary</h2>';
echo '<table class="table table-bordered">';
echo '<thead><tr><th>Description</th><th class="text-end">Amount (OMR)</th></tr></thead>';
echo '<tbody>';
echo '<tr><th>Total Before Discount</th><td class="text-end">'
    . number_format($subtotal, 3) . '</td></tr>';
echo '<tr><th>Discount (' . (float) $invoice["discountPct"] . '%)</th><td class="text-end">('
    . number_format($discountAmount, 3) . ')</td></tr>';
echo '<tr><th>Total After Discount</th><td class="text-end">'
    . number_format($afterDiscount, 3) . '</td></tr>';
echo '<tr><th>VAT (' . (float) $invoice["vatRate"] . '%)</th><td class="text-end">'
    . number_format($vatAmount, 3) . '</td></tr>';
echo '<tr><th>Total Due</th><td class="text-end"><strong>'
    . number_format($totalDue, 3) . '</strong></td></tr>';
echo '</tbody></table>';

echo '<a href="./list.php?customerid=' . (int) $invoice["idCustomer"]
    . '">Back to customer invoices</a>';

echo '</main>';

mysqli_close($con);

echo '</body></html>';