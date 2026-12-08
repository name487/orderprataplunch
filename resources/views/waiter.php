<?php
$staffPage = 'waiter';
$heading = 'Waiter Dashboard';
require __DIR__ . '/includes/auth.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Waiter Dashboard | Pratap Lunch Home</title>
    <meta name="description" content="Approve table orders, answer guest requests and settle bills.">
    <meta name="keywords" content="waiter dashboard, staff panel">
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
        <div class="row g-2 mb-3" id="requests"></div>
        <div class="d-flex flex-wrap gap-2 mb-3" id="sessions"></div>
        <div class="btn-group mb-3">
            <button class="btn btn-sm btn-outline-teal active" data-act="filter" data-id="active">Active</button>
            <button class="btn btn-sm btn-outline-teal" data-act="filter" data-id="pending">Pending</button>
            <button class="btn btn-sm btn-outline-teal" data-act="filter" data-id="served">Served</button>
            <button class="btn btn-sm btn-outline-teal" data-act="filter" data-id="all">All</button>
        </div>
        <div class="row g-3" id="orders"></div>
    </div>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script src="assets/js/store.js?v=8"></script>
    <script src="assets/js/ui.js?v=8"></script>
    <script src="assets/js/waiter.js?v=8"></script>
</body>

</html>