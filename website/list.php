<?php
$title = "Customer Invoices";
$page = "search";
include("header.php");

if (isset($_GET["customerid"])) {
    $id = trim($_GET["customerid"]);
} else {
    $id = "";
}

if (!ctype_digit($id) || (int) $id < 1) {
    echo '<div class="message error">Please enter a valid customer ID (a positive whole number). '
        . '<a href="search.php">Search again</a></div>';
    include("footer.php");
    exit;
}

$id = (int) $id;

try {
    $con = mysqli_connect("localhost", "root", "", "garage");

    // 1. Find the customer.
    $sql = "SELECT firstNameCustomer, lastNameCustomer
            FROM Customer
            WHERE idCustomer = ?";

    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $customer = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$customer) {
        echo '<div class="message error">Sorry, there is no customer with ID ' . $id
            . '. Please check the number and <a href="search.php">search again</a>.</div>';
        mysqli_close($con);
        include("footer.php");
        exit;
    }

    // 2. Get all invoices of this customer (for all of their vehicles).
    $sql = "SELECT Invoice.idInvoice, Invoice.invoiceNo, Invoice.invoiceDate,
                   Vehicle.make, Vehicle.model, Vehicle.plate,
                   invoice_totals.totalDue
            FROM Invoice, Vehicle, invoice_totals
            WHERE Invoice.idVehicle = Vehicle.idVehicle
              AND Invoice.idInvoice = invoice_totals.idInvoice
              AND Vehicle.idCustomer = ?
            ORDER BY Invoice.invoiceDate, Invoice.idInvoice";

    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    mysqli_stmt_close($stmt);

} catch (mysqli_sql_exception $error) {
    echo '<div class="message error">Could not load the invoices. Please try again later. '
        . '<a href="search.php">Go back</a></div>';
    include("footer.php");
    exit;
}

$fullName = $customer["firstNameCustomer"] . " " . $customer["lastNameCustomer"];

echo '<h1>Invoices of ' . htmlspecialchars($fullName) . '</h1>';
echo '<div class="panel">';
echo '<p><strong>Customer ID:</strong> ' . $id . '</p>';
echo '<p><strong>Name:</strong> ' . htmlspecialchars($fullName) . '</p>';
echo '</div>';

if (mysqli_num_rows($result) == 0) {
    echo '<div class="message error">This customer has no invoices yet.</div>';
} else {
    echo '<table class="data">
            <thead>
                <tr>
                    <th>Invoice Number</th>
                    <th>Date</th>
                    <th>Vehicle</th>
                    <th>Plate</th>
                    <th class="amount">Total (OMR)</th>
                </tr>
            </thead>
            <tbody>';

    while ($row = mysqli_fetch_assoc($result)) {
        echo '<tr>';
        echo '<td><a href="invoice.php?idInvoice=' . (int) $row["idInvoice"] . '">'
            . htmlspecialchars($row["invoiceNo"]) . '</a></td>';
        echo '<td>' . date("d/m/Y", strtotime($row["invoiceDate"])) . '</td>';
        echo '<td>' . htmlspecialchars($row["make"] . " " . $row["model"]) . '</td>';
        echo '<td>' . htmlspecialchars($row["plate"]) . '</td>';
        echo '<td class="amount">' . number_format((float) $row["totalDue"], 3) . '</td>';
        echo '</tr>';
    }

    echo '</tbody></table>';
}

mysqli_close($con);

echo '<a href="search.php">Search another customer</a>';

include("footer.php");
?>
