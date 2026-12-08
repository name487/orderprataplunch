<?php
$staffPage = 'admin-menu';
$heading = 'Menu Management';
require __DIR__ . '/includes/auth.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Menu Management | Pratap Lunch Home</title>
    <meta name="description" content="Add and edit dishes, drinks, prices and photos.">
    <meta name="keywords" content="menu management, staff panel">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#123D4A">

    <link rel="icon" type="image/png" href="assets/img/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=Playfair+Display:wght@600;700&amp;display=swap"
        rel="stylesheet">
    <link href="assets/css/core.css?v=8" rel="stylesheet">
    <link href="assets/css/style.css?v=8" rel="stylesheet">
</head>

<body data-area="staff" data-user-role="<?= $user['role'] ?>">

    <?php include __DIR__ . '/includes/header.php'; ?>

    <div id="page">
        <div class="row g-2 mb-2">
            <div class="col-md-5"><input type="search" class="form-control" id="q"
                    placeholder="Search name or category"></div>
            <div class="col-md-3"><select class="form-select" id="fSection">
                    <option value="">Food and Bar</option>
                    <option value="food">Food</option>
                    <option value="bar">Bar</option>
                </select></div>
            <div class="col-md-4 text-md-end"><button class="btn btn-red" data-act="add">+ Add Item</button></div>
        </div>
        <p class="small text-muted" id="count"></p>
        <div class="table-wrap">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Available</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="rows"></tbody>
            </table>
        </div>
    </div>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script src="assets/js/store.js?v=8"></script>
    <script src="assets/js/ui.js?v=8"></script>
    <script src="assets/js/admin-menu.js?v=8"></script>
</body>

</html>