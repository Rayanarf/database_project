<?php
$title = "Add Customer";
$page = "add";
include("header.php");

// Fill the loyalty category drop-down list from the database.
try {
    $con = mysqli_connect("localhost", "root", "", "garage");

    $sql = "SELECT idCategory, label, discount
            FROM Category
            ORDER BY discount";

    $result = mysqli_query($con, $sql);

} catch (mysqli_sql_exception $error) {
    echo '<div class="message error">Could not load the loyalty categories. Please try again later.</div>';
    include("footer.php");
    exit;
}
?>

<div class="row justify-content-center">
    <div class="col-12 col-md-6">
        <h1>Add Customer</h1>

        <form action="insert.php" method="post" class="panel">
            <div class="mb-3">
                <label for="fname" class="form-label">First Name</label>
                <input type="text" id="fname" name="fname" class="form-control" maxlength="50">
            </div>

            <div class="mb-3">
                <label for="lname" class="form-label">Last Name</label>
                <input type="text" id="lname" name="lname" class="form-control" maxlength="50">
            </div>

            <div class="mb-3">
                <label for="phone" class="form-label">Phone (8 digits)</label>
                <input type="tel" id="phone" name="phone" class="form-control" maxlength="8">
            </div>

            <div class="mb-3">
                <label for="address" class="form-label">Address</label>
                <input type="text" id="address" name="address" class="form-control" maxlength="255">
            </div>

            <div class="mb-3">
                <label for="category" class="form-label">Loyalty Category</label>
                <select id="category" name="category" class="form-select">
                    <?php
                    while ($row = mysqli_fetch_assoc($result)) {
                        echo '<option value="' . (int) $row["idCategory"] . '">'
                            . htmlspecialchars($row["label"])
                            . ' (' . (float) $row["discount"] . '% discount)</option>';
                    }
                    mysqli_close($con);
                    ?>
                </select>
            </div>

            <button type="submit" class="btn btn-outline-dark">Save Customer</button>
        </form>
    </div>
</div>

<?php
include("footer.php");
?>
