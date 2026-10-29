{{-- Printed as a string: with PHP short_open_tag on (as on our cPanel hosts) a literal <? opening line is parsed as PHP and the page crashes. --}}
{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0">
    <channel>
        <title>{{ $siteName }} — Blog</title>
        <link>{{ url('/blog') }}</link>
        <description>{{ $siteDescription }}</description>
        <language>en-us</language>
        <lastBuildDate>{{ now()->toRfc2822String() }}</lastBuildDate>
@foreach ($posts as $post)
        <item>
            <title>{{ $post->title }}</title>
            <link>{{ url('/blog/'.$post->slug) }}</link>
            <guid isPermaLink="true">{{ url('/blog/'.$post->slug) }}</guid>
            <pubDate>{{ $post->published_at->toRfc2822String() }}</pubDate>
@if ($post->author)
            <author>{{ $post->author->name }}</author>
@endif
            <description><![CDATA[{{ $post->excerpt }}]]></description>
        </item>
@endforeach
    </channel>
</rss>
