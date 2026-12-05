<?php

include("header.html");

if (isset($_GET["customerid"])) {
    $id = $_GET["customerid"];
} else {
    $id = "";
}

if (!is_string($id) || !ctype_digit($id) || (int) $id < 1) {
    die('Please enter a valid customer ID. <a href="./invoice.html">Go back</a>');
}

$id = (int) $id;

try {
    $con = mysqli_connect("localhost", "root", "", "garage");

    $sql = "SELECT
                Vehicle.*,
                Customer.firstNameCustomer,
                Customer.lastNameCustomer,
                Invoice.idInvoice,
                Invoice.invoiceNo,
                Invoice.invoiceDate,
                invoice_totals.totalDue
            FROM Customer, Vehicle, Invoice, invoice_totals
            WHERE Vehicle.idCustomer = Customer.idCustomer
            AND Invoice.idVehicle = Vehicle.idVehicle
            AND invoice_totals.idInvoice = Invoice.idInvoice
            AND Customer.idCustomer = $id
            ORDER BY Vehicle.idVehicle, Invoice.invoiceDate, Invoice.idInvoice;";

    $result = mysqli_query($con, $sql);

} catch (mysqli_sql_exception) {
    die('Could not load the vehicles and invoices. <a href="./invoice.html">Go back</a>');
}

echo '<main class="container py-4">';
echo '<h1 class="h3 mb-3">Customer Vehicles and Invoices</h1>';

if (mysqli_num_rows($result) === 0) {
    echo '<p>No vehicles found for customer ID ' . $id . '.</p>';
} else {
    $customer = mysqli_fetch_assoc($result);
    $fullName = $customer["firstNameCustomer"] . " " . $customer["lastNameCustomer"];

    echo '<p class="border rounded px-3 py-2 mb-3">'
    . '<strong>Customer ID:</strong> ' . (int) $id
    . ' <span class="mx-2">|</span> '
    . '<strong>Customer Name:</strong> ' . htmlspecialchars($fullName)
    . '</p>';
    

    mysqli_data_seek($result, 0);

    echo '
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Vehicle ID</th>
                        <th>Plate</th>
                        <th>Make</th>
                        <th>Model</th>
                        <th>Model Year</th>
                        <th>Invoice Number</th>
                        <th>Invoice Date</th>
                        <th class="text-end">Total (OMR)</th>
                    </tr>
                </thead>
                <tbody>';

    while ($row = mysqli_fetch_assoc($result)) {
        echo '<tr>';
        echo '<td>' . (int) $row["idVehicle"] . '</td>';
        echo '<td>' . htmlspecialchars($row["plate"]) . '</td>';
        echo '<td>' . htmlspecialchars($row["make"]) . '</td>';
        echo '<td>' . htmlspecialchars($row["model"]) . '</td>';
        echo '<td>' . (int) $row["modelYear"] . '</td>';

        if ($row["idInvoice"] === null) {
            echo '<td colspan="3">No invoices</td>';
        } else {
            echo '<td><a href="invoice.php?idInvoice=' . (int) $row["idInvoice"] . '">'
                . htmlspecialchars($row["invoiceNo"]) . '</a></td>';

            echo '<td>' . htmlspecialchars($row["invoiceDate"]) . '</td>';
            echo '<td class="text-end">'
                . ($row["totalDue"] === null ? '—' : number_format((float) $row["totalDue"], 3))
                . '</td>';
        }

        echo '</tr>';
    }

    echo '</tbody></table></div>';
}

echo '<a href="./invoice.html">Search again</a>';
echo '</main>';

mysqli_close($con);

echo '</body></html>';