@use('Illuminate\Support\Facades\URL')
{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($resumes as $resume)
    <url>
        <loc>{{ URL::route('resume.home', ['language' => $resume->locale]) }}</loc>
        <lastmod>{{ $resume->updated_at->toAtomString() }}</lastmod>
    </url>
@endforeach
</urlset>
