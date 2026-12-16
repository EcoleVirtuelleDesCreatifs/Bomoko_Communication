{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:content="http://purl.org/rss/1.0/modules/content/">
<channel>
  <title>Analyses – BOMOKO</title>
  <link>{{ route('analyses.index') }}</link>
  <atom:link href="{{ route('feed') }}" rel="self" type="application/rss+xml"/>
  <description>Décryptages et tribunes de BOMOKO, agence de communication à Abidjan.</description>
  <language>fr-FR</language>
  @if($articles->first())<lastBuildDate>{{ $articles->first()->published_at->toRssString() }}</lastBuildDate>@endif
@foreach($articles as $a)
  <item>
    <title>{{ $a->title }}</title>
    <link>{{ $a->url() }}</link>
    <guid isPermaLink="true">{{ $a->url() }}</guid>
    <pubDate>{{ $a->published_at->toRssString() }}</pubDate>
    @if($a->category)<category>{{ $a->category->name }}</category>@endif
    <description>{{ $a->metaDescription() }}</description>
    @if($a->cover_image)<enclosure url="{{ media_share_url($a->cover_image) }}" type="image/{{ str_ends_with($a->cover_image, '.webp') ? 'webp' : 'jpeg' }}" length="0"/>@endif
  </item>
@endforeach
</channel>
</rss>
