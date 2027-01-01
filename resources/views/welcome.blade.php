<!DOCTYPE html>
<html lang="lv">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $title }}</title>
        <meta name="description" content="{{ $description }}">
        <meta name="theme-color" content="#06402B">
        <meta property="og:type" content="{{ $ogType ?? 'website' }}">
        <meta property="og:site_name" content="Top Care Group">
        <meta property="og:title" content="{{ $title }}">
        <meta property="og:description" content="{{ $description }}">
        <meta property="og:image" content="{{ $ogImage }}">
        @if ($canonicalUrl)
            <meta property="og:url" content="{{ $canonicalUrl }}">
        @endif
        <meta property="og:locale" content="lv_LV">
        <meta name="twitter:card" content="summary_large_image">
        @if ($canonicalUrl)
            <link rel="canonical" href="{{ $canonicalUrl }}">
        @endif
        <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
        <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <style>
            #app > header, #app > main, #app > footer { max-width: 920px; margin: 0 auto; padding: 1.25rem; font-family: system-ui, sans-serif; color: #12261f; line-height: 1.7; }
            #app > header nav a { margin-right: 1rem; color: #06402b; }
            #app > main img { max-width: 100%; height: auto; }
            #app > main table { width: 100%; border-collapse: collapse; font-size: .9rem; }
            #app > main td, #app > main th { border-bottom: 1px solid #dfe8e3; padding: .3rem .4rem; text-align: left; }
        </style>
        @foreach ($jsonLd ?? [] as $schema)
            <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
        @endforeach

        <script>
            window.TopCarePageSlug = @json($pageSlug ?? null);
            window.TopCarePageContent = @json($pageContent ?? []);
            window.TopCareGalleryImages = @json($galleryImages ?? []);
            window.TopCareBeforeAfterItems = @json($beforeAfterItems ?? []);
            window.TopCareCalculator = @json($calculator ?? null);
        </script>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body>
        {{-- Vue replaces this on mount. It is what crawlers without JavaScript read. --}}
        <div id="app">
            <header>
                <a href="/">Top Care Group</a>
                <nav>
                    <a href="/pakalpojumi">Pakalpojumi</a>
                    <a href="/pakalpojumi/brugesana">Bruģēšana</a>
                    <a href="/kalkulators">Kalkulators</a>
                    <a href="/galerija">Galerija</a>
                    <a href="/par-mums">Par mums</a>
                    <a href="/pirms-pec">Pirms / Pēc</a>
                    <a href="/blogs">Blogs</a>
                    <a href="/kontakti">Kontakti</a>
                </nav>
            </header>
            <main>
                <h1>{{ $fallback['h1'] }}</h1>
                @if (! empty($fallback['text']))
                    <p>{{ $fallback['text'] }}</p>
                @endif
                @if (! empty($fallback['html']))
                    <article>{!! $fallback['html'] !!}</article>
                @endif
                @if (! empty($calculator['categories']))
                    @include('partials.calculator-pricelist', ['calculator' => $calculator])
                @endif
            </main>
            <footer>
                <p>SIA Top Care Group · Tālr. <a href="tel:+37128842265">+371 28842265</a> · <a href="mailto:topcare.lv@gmail.com">topcare.lv@gmail.com</a></p>
            </footer>
        </div>
    </body>
</html>
