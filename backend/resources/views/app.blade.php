<!DOCTYPE html>
@php
    // The installer's own pages render through this same shell, and the
    // database isn't configured yet at that point — a real deployment
    // (not just a hypothetical) hit exactly this: SiteSetting::current()
    // throws before the DB exists, taking the installer down with it.
    // Same safely()-with-fallback posture as HandleInertiaRequests uses
    // for every other DB-touching shared value.
    try {
        $settings = \App\Models\SiteSetting::current();
    } catch (\Throwable) {
        $settings = (object) [
            'default_theme' => 'dark',
            'brand_name' => config('app.name', 'Laravel'),
            'favicon_path' => null,
            'short_name' => null,
            'accent_color' => '#ffa600',
        ];
    }
@endphp
<html lang="en" data-theme="{{ $settings->default_theme }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @include('partials.seo')

    @if ($settings->favicon_path)
        <link rel="icon" href="{{ $settings->favicon_path }}">
        <link rel="apple-touch-icon" href="{{ $settings->favicon_path }}">
    @endif

    <link rel="manifest" href="{{ route('manifest') }}">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <meta name="theme-color" content="{{ $settings->accent_color ?? '#ffa600' }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ $settings->short_name ?? $settings->brand_name }}">

    <script>
        (function () {
            try {
                var stored = localStorage.getItem('nx-admin-theme');
                var theme = stored === 'light' || stored === 'dark' ? stored : {{ Illuminate\Support\Js::from($settings->default_theme) }};
                document.documentElement.setAttribute('data-theme', theme);
            } catch (e) {}
        })();
    </script>

    @viteReactRefresh
    @php
        // The current page's own chunk goes into the first response, so the
        // browser fetches it alongside app.js instead of only discovering it
        // after app.js has downloaded and run (one less round trip on slow
        // mobile networks). Only when the build actually has that chunk — an
        // installer or error page must never fail over a missing entry.
        $viteEntries = ['resources/css/app.css', 'resources/js/app.tsx'];
        try {
            $pageEntry = 'resources/js/Pages/'.($page['component'] ?? '').'.tsx';
            $manifest = public_path('build/manifest.json');
            if (isset($page['component']) && (\Illuminate\Support\Facades\Vite::isRunningHot() || (is_file($manifest) && array_key_exists($pageEntry, json_decode((string) file_get_contents($manifest), true) ?: [])))) {
                $viteEntries[] = $pageEntry;
            }
        } catch (\Throwable) {
        }
    @endphp
    @vite($viteEntries)
    @inertiaHead
</head>
<body class="antialiased">
    @inertia
</body>
</html>
