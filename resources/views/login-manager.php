<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Manager Login | Pratap Lunch Home</title>
    <meta name="description" content="Sign in page for Pratap Lunch Home manager staff.">
    <meta name="keywords" content="manager login">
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

<body data-area="public" data-role="manager">

    <?php include __DIR__ . '/includes/header.php'; ?>

    <div class="container login-wrap">
        <div class="card w-100" style="max-width:400px">
            <form class="card-body p-4" id="login">
                <h1 class="h4 mb-3">Manager Login</h1>
                <input class="form-control mb-2" id="u" placeholder="Username" autocomplete="username" required>
                <input class="form-control mb-3" id="p" type="password" placeholder="Password"
                    autocomplete="current-password" required>
                <button class="btn btn-red w-100">Sign in</button>
                <p class="small text-muted mt-3 mb-0"><a href="login.php">Other staff logins</a></p>
            </form>
        </div>
    </div>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script src="assets/js/store.js?v=8"></script>
    <script src="assets/js/ui.js?v=8"></script>
    <script src="assets/js/login.js?v=8"></script>
</body>

</html>