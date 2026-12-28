{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach($urls as $u)
@foreach(['fr' => $u['loc'], 'en' => english_url($u['loc'])] as $loc)
  <url>
    <loc>{{ $loc }}</loc>
    <xhtml:link rel="alternate" hreflang="fr" href="{{ $u['loc'] }}"/>
    <xhtml:link rel="alternate" hreflang="en" href="{{ english_url($u['loc']) }}"/>
    <lastmod>{{ \Illuminate\Support\Carbon::parse($u['lastmod'])->toAtomString() }}</lastmod>
    <changefreq>{{ $u['changefreq'] }}</changefreq>
    <priority>{{ number_format($u['priority'], 1) }}</priority>
@if(!empty($u['image']))
    <image:image><image:loc>{{ $u['image'] }}</image:loc><image:title>{{ $u['image_title'] }}</image:title></image:image>
@endif
  </url>
@endforeach
@endforeach
</urlset>
