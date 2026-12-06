<?php
$title = "Home";
$page = "home";
include("header.php");
?>

<div class="row justify-content-center">
    <div class="col-12 col-md-8">
        <h1>Welcome to Fast Fix Garage</h1>

        <div class="panel">
            <p class="mb-3">Choose what you want to do:</p>
            <div class="d-flex flex-wrap gap-2">
                <a href="addcustomer.php" class="btn btn-outline-dark">Add Customer</a>
                <a href="search.php" class="btn btn-outline-dark">Find Customer Invoices</a>
            </div>
        </div>
    </div>
</div>

<?php
include("footer.php");
?>
