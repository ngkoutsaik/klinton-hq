@use('Illuminate\Support\Facades\App')
@use('Illuminate\Support\Facades\URL')
<!doctype html>
<html lang="{{ str_replace('_', '-', App::getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Page not found</title>
    @vite('resources/css/resume.css')
</head>
<body>
<main class="resume coming-soon">
    <h1 class="resume-name">Page not found</h1>
    <p class="coming-soon-text">This page doesn't exist, or isn't available in this language yet.</p>
    {{-- Not route('resume.home'): SetLocale overwrites app.locale, and unmatched URLs never set {language}. --}}
    <a href="{{ URL::to('/') }}" class="button page-not-found-button">Go to the homepage</a>
</main>
</body>
</html>
