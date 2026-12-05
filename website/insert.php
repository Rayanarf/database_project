<?php
include("header.html");

$firstName = trim($_POST["fname"]);
$lastName  = trim($_POST["lname"]);
$phone     = trim($_POST["phone"]);
$address   = trim($_POST["address"]);
$category  = $_POST["category"];

if ($firstName === "" || $lastName === "" || $phone === "" ||
    $address === "" || $category === "") {
    die('Please fill in all required fields. <a href="./addcustomer.html">Go back</a>');
}

if (!preg_match('/^[A-Za-z\s]+$/', $firstName) ||
    !preg_match('/^[A-Za-z\s]+$/', $lastName)) {
    die('Names can only contain English letters and spaces. <a href="./addcustomer.html">Go back</a>');
}

if (strlen($phone) !== 8 || !ctype_digit($phone) || $phone[0] === "0") {    
    die('Please enter an 8-digit local phone number. <a href="./addcustomer.html">Go back</a>');
    
}

$phoneNumber = (int) $phone;
$categoryId = (int) $category;

try {
    $con = mysqli_connect("localhost", "root", "", "garage");

    $sql = "INSERT INTO Customer
            (firstNameCustomer, lastNameCustomer, phone, address, idCategory)
            VALUES ('$firstName', '$lastName', $phoneNumber, '$address', $categoryId)";

    mysqli_query($con, $sql);

    echo "Customer added. New ID: " . mysqli_insert_id($con);
    echo '<p>To add a customer <a href="./addcustomer.html">click here</a></p>';
    mysqli_close($con);

} catch (mysqli_sql_exception $error) {
    if ($error->getCode() === 1062) {
        echo 'A customer with the same name and phone already exists. <a href="./addcustomer.html">Go back</a>';
    } else {
        echo 'Unable to save the customer. <a href="./addcustomer.html">Go back</a>';
    }
}

?>

