{{-- Search engine and social sharing tags for public pages. Expects $title, $description, $url and $schemaPage (the second @graph entry). --}}
    <link rel="canonical" href="{{ $url }}">

    <!-- Social sharing -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Pratap Lunch Home">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $url }}">
    <meta property="og:image" content="{{ asset('assets/img/hero.jpg') }}">
    <meta name="twitter:card" content="summary_large_image">

    <!-- Schema -->
    <script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'Restaurant',
                '@id' => route('home').'#restaurant',
                'name' => 'Pratap Lunch Home',
                'url' => route('home'),
                'image' => asset('assets/img/hero.jpg'),
                'logo' => asset('assets/img/logo.png'),
                'foundingDate' => '1961',
                'servesCuisine' => ['Mangalorean', 'Seafood'],
                'telephone' => '+91-22-22871101',
                'address' => [
                    '@type' => 'PostalAddress',
                    'streetAddress' => '79 Janmabhoomi Marg, Fort',
                    'addressLocality' => 'Mumbai',
                    'addressRegion' => 'Maharashtra',
                    'addressCountry' => 'IN',
                ],
                'hasMenu' => route('menu'),
            ],
            [
                '@type' => $schemaPage,
                'name' => $title,
                'description' => $description,
                'url' => $url,
                'about' => ['@id' => route('home').'#restaurant'],
            ],
        ],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}
    </script>
