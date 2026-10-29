@php($seo = \App\Support\Seo\ServerSeo::for($page ?? []))
@if ($seo)
    {{-- Server-rendered so search engines and social previews see real tags without running JavaScript. The
         `inertia` attribute lets the client swap them for the React <Seo> tags on load rather than duplicate them. --}}
    <title inertia>{{ $seo['fullTitle'] }}</title>
    <meta inertia name="description" content="{{ $seo['description'] }}">
    <link inertia rel="canonical" href="{{ $seo['canonical'] }}">
    <meta inertia name="robots" content="{{ $seo['robots'] }}">
    <meta inertia property="og:site_name" content="{{ $seo['siteName'] }}">
    <meta inertia property="og:locale" content="en_GH">
    <meta inertia property="og:type" content="{{ $seo['type'] }}">
    <meta inertia property="og:title" content="{{ $seo['fullTitle'] }}">
    <meta inertia property="og:description" content="{{ $seo['description'] }}">
    <meta inertia property="og:url" content="{{ $seo['canonical'] }}">
    @if ($seo['image'])
        <meta inertia property="og:image" content="{{ $seo['image'] }}">
        <meta inertia property="og:image:alt" content="{{ $seo['imageAlt'] }}">
    @endif
    <meta inertia name="twitter:card" content="{{ $seo['image'] ? 'summary_large_image' : 'summary' }}">
    <meta inertia name="twitter:title" content="{{ $seo['fullTitle'] }}">
    <meta inertia name="twitter:description" content="{{ $seo['description'] }}">
    @if ($seo['image'])
        <meta inertia name="twitter:image" content="{{ $seo['image'] }}">
    @endif
    <link rel="alternate" type="application/rss+xml" title="{{ $seo['siteName'] }} Blog" href="{{ url('/blog/feed') }}">
    @if ($seo['jsonLd'])
        {{-- No `inertia` attribute: structured data stays for crawlers that render JavaScript. Written '@'.'context'
             because a literal @context is a Blade directive. JSON_HEX_* keeps a "</script>" in any title harmless. --}}
        <script type="application/ld+json">{!! json_encode(['@'.'context' => 'https://schema.org', '@graph' => $seo['jsonLd']], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endif
@else
    <title inertia>{{ config('app.name', $settings->brand_name ?? 'NexxBuild') }}</title>
@endif
