<?php
// Shared header and navigation menu for every page.
// Each page sets $title and $page before: include("header.php");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $title; ?> | Fast Fix Garage</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link href="style.css" rel="stylesheet">
</head>
<body>
    <header class="site-header">
        <div class="container d-flex flex-wrap align-items-center justify-content-between py-3">
            <a href="index.php" class="brand">Fast Fix Garage</a>

            <nav class="nav" aria-label="Main navigation">
                <a href="index.php" class="nav-link <?php if ($page == "home") { echo "active"; } ?>">Home</a>
                <a href="addcustomer.php" class="nav-link <?php if ($page == "add") { echo "active"; } ?>">Add Customer</a>
                <a href="search.php" class="nav-link <?php if ($page == "search") { echo "active"; } ?>">Find Invoices</a>
            </nav>
        </div>
    </header>

    <main class="container py-4">
