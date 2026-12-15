{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">

    @foreach ($microsites as $shortlink)
        <url>
            <loc>{{ url('/m/' . $shortlink) }}</loc>
        </url>
    @endforeach

</urlset>