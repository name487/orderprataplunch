<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Staff Login | Pratap Lunch Home</title>
    <meta name="description" content="Choose your staff login: admin, manager, waiter, kitchen or bar.">
    <meta name="keywords" content="staff login">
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

<body data-area="public">

    <?php include __DIR__ . '/includes/header.php'; ?>

    <div class="container login-wrap">
        <div class="card w-100" style="max-width:400px">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Staff Login</h1>
                <div class="d-grid gap-2">
                    <a class="btn btn-outline-teal py-2" href="login-admin.php">Admin login</a>
                    <a class="btn btn-outline-teal py-2" href="login-manager.php">Manager login</a>
                    <a class="btn btn-outline-teal py-2" href="login-waiter.php">Waiter login</a>
                    <a class="btn btn-outline-teal py-2" href="login-kitchen.php">Kitchen login</a>
                    <a class="btn btn-outline-teal py-2" href="login-bar.php">Bar login</a>
                </div>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/includes/footer.php'; ?>

</body>

</html>