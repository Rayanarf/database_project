<?php
$title = "Add Customer";
$page = "add";
include("header.php");

if (!isset($_POST["fname"], $_POST["lname"], $_POST["phone"], $_POST["address"], $_POST["category"])) {
    echo '<div class="message error">Please use the <a href="addcustomer.php">Add Customer form</a>.</div>';
    include("footer.php");
    exit;
}

$firstName = trim($_POST["fname"]);
$lastName  = trim($_POST["lname"]);
$phone     = trim($_POST["phone"]);
$address   = trim($_POST["address"]);
$category  = trim($_POST["category"]);

// 1. Validate on the server. All problems are collected and shown together.
$errors = [];

if ($firstName === "" || $lastName === "" || $phone === "" ||
    $address === "" || $category === "") {
    $errors[] = "Please fill in all fields.";
}

if ($firstName !== "" && !preg_match("/^[A-Za-z' -]{1,50}$/", $firstName)) {
    $errors[] = "First name can only contain English letters, spaces, hyphens and apostrophes (max 50).";
}

if ($lastName !== "" && !preg_match("/^[A-Za-z' -]{1,50}$/", $lastName)) {
    $errors[] = "Last name can only contain English letters, spaces, hyphens and apostrophes (max 50).";
}

if ($phone !== "" && !preg_match("/^[1-9][0-9]{7}$/", $phone)) {
    $errors[] = "Phone must be an 8-digit local number that does not start with 0 (for example 99123456).";
}

if (strlen($address) > 255) {
    $errors[] = "Address is too long (max 255 characters).";
}

if ($category !== "" && !ctype_digit($category)) {
    $errors[] = "Please choose a loyalty category from the list.";
}

if (count($errors) > 0) {
    echo '<div class="message error"><strong>The customer was not saved:</strong><ul>';
    foreach ($errors as $error) {
        echo '<li>' . $error . '</li>';
    }
    echo '</ul><a href="addcustomer.php">Go back to the form</a></div>';
    include("footer.php");
    exit;
}

$phoneNumber = (int) $phone;
$categoryId  = (int) $category;

try {
    $con = mysqli_connect("localhost", "root", "", "garage");

    // 2. Refuse duplicates: same first name, last name and phone.
    $sql = "SELECT idCustomer
            FROM Customer
            WHERE firstNameCustomer = ? AND lastNameCustomer = ? AND phone = ?";

    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "ssi", $firstName, $lastName, $phoneNumber);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $existing = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if ($existing) {
        echo '<div class="message error">A customer with the same name and phone already exists (ID '
            . (int) $existing["idCustomer"] . '). The customer was not saved. '
            . '<a href="addcustomer.php">Go back to the form</a></div>';
        mysqli_close($con);
        include("footer.php");
        exit;
    }

    // 3. Insert the new customer with a prepared statement.
    $sql = "INSERT INTO Customer
            (firstNameCustomer, lastNameCustomer, phone, address, idCategory)
            VALUES (?, ?, ?, ?, ?)";

    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "ssisi", $firstName, $lastName, $phoneNumber, $address, $categoryId);
    mysqli_stmt_execute($stmt);
    $newId = mysqli_insert_id($con);
    mysqli_stmt_close($stmt);
    mysqli_close($con);

} catch (mysqli_sql_exception $error) {
    if ($error->getCode() == 1062) {
        // Backup: the UNIQUE constraint on (first name, last name, phone) also refuses duplicates.
        $message = "A customer with the same name and phone already exists.";
    } else if ($error->getCode() == 1452) {
        // The foreign key refuses a category id that is not in the Category table.
        $message = "Please choose a loyalty category from the list.";
    } else {
        $message = "Unable to save the customer. Please try again.";
    }
    echo '<div class="message error">' . $message
        . ' <a href="addcustomer.php">Go back to the form</a></div>';
    include("footer.php");
    exit;
}

// 4. Confirmation with the new customer id.
echo '<div class="message success">';
echo '<strong>Customer added.</strong> New customer ID: <strong>' . (int) $newId . '</strong><br>';
echo htmlspecialchars($firstName . " " . $lastName) . ' · ' . $phoneNumber;
echo '</div>';
echo '<a href="addcustomer.php" class="btn btn-outline-dark">Add another customer</a>';

include("footer.php");
?>
