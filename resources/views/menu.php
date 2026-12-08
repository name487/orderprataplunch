<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Digital Food &amp; Bar Menu | Pratap Lunch Home</title>
    <meta name="description"
        content="Browse the food and bar menu of Pratap Lunch Home, Fort, Mumbai, and order from your table by scanning the QR code.">
    <meta name="keywords" content="Pratap Lunch Home menu, seafood menu Mumbai, bar menu Fort, QR ordering">
    <meta name="robots" content="index, follow">
    <meta name="theme-color" content="#123D4A">

    <link rel="canonical" href="https://www.prataplunchhome.in/menu.php">

    <!-- Social sharing -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Pratap Lunch Home">
    <meta property="og:title" content="Digital Food &amp; Bar Menu | Pratap Lunch Home">
    <meta property="og:description"
        content="Browse the food and bar menu of Pratap Lunch Home, Fort, Mumbai, and order from your table by scanning the QR code.">
    <meta property="og:url" content="https://www.prataplunchhome.in/menu.php">
    <meta property="og:image" content="https://www.prataplunchhome.in/assets/img/hero.jpg">
    <meta name="twitter:card" content="summary_large_image">

    <!-- Schema -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@graph": [{
                "@type": "Restaurant",
                "@id": "https://www.prataplunchhome.in/#restaurant",
                "name": "Pratap Lunch Home",
                "url": "https://www.prataplunchhome.in/",
                "image": "https://www.prataplunchhome.in/assets/img/hero.jpg",
                "logo": "https://www.prataplunchhome.in/assets/img/logo.png",
                "foundingDate": "1961",
                "servesCuisine": [
                    "Mangalorean",
                    "Seafood"
                ],
                "telephone": "+91-22-22871101",
                "address": {
                    "@type": "PostalAddress",
                    "streetAddress": "79 Janmabhoomi Marg, Fort",
                    "addressLocality": "Mumbai",
                    "addressRegion": "Maharashtra",
                    "addressCountry": "IN"
                },
                "hasMenu": "https://www.prataplunchhome.in/menu.php"
            },
            {
                "@type": "Menu",
                "name": "Digital Food & Bar Menu | Pratap Lunch Home",
                "description": "Browse the food and bar menu of Pratap Lunch Home, Fort, Mumbai, and order from your table by scanning the QR code.",
                "url": "https://www.prataplunchhome.in/menu.php",
                "about": {
                    "@id": "https://www.prataplunchhome.in/#restaurant"
                }
            }
        ]
    }
    </script>

    <link rel="icon" type="image/png" href="assets/img/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=Playfair+Display:wght@600;700&amp;display=swap"
        rel="stylesheet">
    <link href="assets/css/core.css?v=8" rel="stylesheet">
    <link href="assets/css/style.css?v=8" rel="stylesheet">
</head>

<body data-area="public" class="has-cartbar">

    <?php include __DIR__ . '/includes/header.php'; ?>

    <div class="welcome text-center">
        <div class="container">
            <p class="text-gold mb-1 small fw-semibold">SINCE 1961</p>
            <h1 class="h2">Welcome to Pratap Lunch Home</h1>
            <p class="mb-0">Coastal seafood, cooked fresh for your table.</p>
        </div>
    </div>
    <div class="container pb-4">
        <div id="notice"></div>
        <div class="menu-switch my-3">
            <button data-act="section" data-id="food" class="active"><i class="bi bi-egg-fried"></i> Food Menu</button>
            <button data-act="section" data-id="bar"><i class="bi bi-cup-straw"></i> Bar &amp; Beverages</button>
        </div>
        <input type="search" class="form-control search" id="search" placeholder="Search the menu…"
            aria-label="Search the menu">
        <div class="form-check form-switch mt-2" id="vegWrap"><input class="form-check-input" type="checkbox"
                id="vegOnly"><label class="form-check-label" for="vegOnly">Veg only</label></div>
        <div class="cats" id="cats"></div>
        <div id="barNote"></div>
        <div id="featured"></div>
        <div id="list">
            <p class="text-center py-5">Loading the menu…</p>
        </div>
        <noscript>
            <p class="alert alert-warning">Please turn on JavaScript to see the menu and order.</p>
        </noscript>
    </div>
    <button class="btn btn-gold help-fab" data-act="help" aria-label="Call waiter and assistance"><i
            class="bi bi-bell"></i></button>
    <button class="btn btn-red cartbar d-none" id="cartBar" data-act="cart"></button>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script src="assets/js/store.js?v=8"></script>
    <script src="assets/js/ui.js?v=8"></script>
    <script src="assets/js/menu.js?v=8"></script>
</body>

</html>