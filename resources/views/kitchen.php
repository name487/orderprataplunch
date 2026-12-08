<?php
$staffPage = 'kitchen';
$heading = 'Kitchen Display';
require __DIR__ . '/includes/auth.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Kitchen Display | Pratap Lunch Home</title>
    <meta name="description" content="Food orders confirmed by the waiter, by preparation status.">
    <meta name="keywords" content="kitchen display, staff panel">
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

<body data-area="staff" data-station="kitchen" class="kds" data-user-role="<?= $user['role'] ?>">

    <?php include __DIR__ . '/includes/header.php'; ?>

    <div id="page">
        <div class="row g-3" id="board"></div>
    </div>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script src="assets/js/store.js?v=8"></script>
    <script src="assets/js/ui.js?v=8"></script>
    <script src="assets/js/station.js?v=8"></script>
</body>

</html>