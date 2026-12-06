<?php
$title = "Find Invoices";
$page = "search";
include("header.php");
?>

<div class="row justify-content-center">
    <div class="col-12 col-md-6">
        <h1>Find Customer Invoices</h1>

        <form action="list.php" method="get" class="panel">
            <div class="mb-3">
                <label for="customerid" class="form-label">Customer ID</label>
                <input type="text" id="customerid" name="customerid"
                       class="form-control" inputmode="numeric">
            </div>

            <button type="submit" class="btn btn-outline-dark">Find Invoices</button>
        </form>
    </div>
</div>

<?php
include("footer.php");
?>
