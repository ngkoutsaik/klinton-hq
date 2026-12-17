@use('Illuminate\Support\Facades\Config')
@php
    $user = $resume->user;
    $fullName = trim("{$user->first_name} {$user->last_name}") ?: $user->name;
    $extraInfos = $resume->activeExtraInfo;
    $links = $resume->links?->sortBy('order');
    $workExperiences = $resume->workExperiences?->sortBy('order');
    $education = $resume->education?->sortBy('order');
    $skills = $resume->activeSkills;
    $skillsByType = $skills->groupBy(fn ($skill) => $skill->type->value);
    $showContactForm = Config::boolean('contact.enabled') ;
    $contactEmail = Config::get('contact.email');
    $contactUrl = match (true) {
        $showContactForm => '#contact',
        filled($contactEmail) => "mailto:{$contactEmail}",
        default => null,
    };
    $appName = Config::string('app.name');

    $jobTitle = 'Senior Software Engineer';
    $pageTitle = "{$fullName} – {$jobTitle}";
    $introText = strip_tags((string) $resume->intro);
    $description = Str::limit(Str::squish(html_entity_decode($introText, ENT_QUOTES)), 155)
        ?: "Resume of {$fullName}, {$jobTitle}.";
    $canonicalUrl = url('/');
    $currentExperience = $workExperiences->first(fn ($experience) => $experience->in_progress || ! $experience->end_year);
    $personSchema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Person',
        'name' => $fullName,
        'jobTitle' => $jobTitle,
        'url' => $canonicalUrl,
        'description' => $description,
        'sameAs' => $links->pluck('url')->filter(fn ($url) => Str::startsWith($url, ['http://', 'https://']))->unique()->values()->all(),
        'knowsAbout' => $skills->pluck('name')->values()->all(),
        'worksFor' => $currentExperience ? ['@type' => 'Organization', 'name' => $currentExperience->organization] : null,
    ]);
@endphp
        <!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">

    <meta property="og:type" content="profile">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    @if($user->first_name && $user->last_name)
        <meta property="profile:first_name" content="{{ $user->first_name }}">
        <meta property="profile:last_name" content="{{ $user->last_name }}">
    @endif
    <meta property="og:image" content="{{ URL::asset('social-preview.png') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="{{ $pageTitle }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $description }}">
    @vite('resources/css/home.css')
    <script type="application/ld+json">{!! json_encode($personSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
</head>
<body>
<header class="site-header">
    <div class="container navigation">
        <a class="navigation-home" href="#top">{{$appName}}</a>
        <nav class="navigation-menu">
            <a href="#work">Work</a>
            <a href="#experience">Experience</a>
            <a href="#skills">Skills</a>
            @if($contactUrl)
                <a href="{{ $contactUrl }}">Contact</a>
            @endif
        </nav>
    </div>
</header>
<main class="container">

    <div class="resume-identity">
        <div class="resume-heading">
            <h1 class="resume-name">{{ $fullName }}</h1>
        </div>

        @if($extraInfos)
            <p class="extra-info">{{ $extraInfos->pluck('value')->implode(' | ') }}</p>
        @endif

        @if($links->isNotEmpty())
            <ul class="link-list">
                @foreach($links as $link)
                    <li>
                        <a href="{{ $link->url }}"
                           @if($link->open_in_new_tab) target="_blank" rel="me noopener noreferrer"
                           @else rel="me" @endif>
                            <svg class="icon" xmlns="http://www.w3.org/2000/svg" width="15" height="15"
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/>
                                <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>
                            </svg>
                            {{ $link->title ?: $link->url }}
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="header-actions">
        @if($contactUrl)
            <a href="{{ $contactUrl }}" class="button">
                <svg class="icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16"
                     viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect width="20" height="16" x="2" y="4" rx="2"/>
                    <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
                </svg>
                Contact
            </a>
        @endif
        <a href="{{route('resume.download')}}" class="button">
            <svg class="icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16"
                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                <polyline points="7 10 12 15 17 10"/>
                <line x1="12" x2="12" y1="15" y2="3"/>
            </svg>
            Download CV
        </a>
    </div>

    @if($resume->intro)
        <section class="resume-section">
            <h2 class="section-title">About</h2>
            <div class="rich-text">{!! $resume->intro !!}</div>
        </section>
    @endif

    <div id="experience">
        @if($workExperiences->isNotEmpty())
            <x-resume-entries title='Work Experience' :entries="$workExperiences"></x-resume-entries>
        @endif

        @if($education->isNotEmpty())
            <x-resume-entries title="Education" :entries="$education"></x-resume-entries>
        @endif
    </div>
    <div id="skills">
        @if($skillsByType->isNotEmpty())
            <x-resume-skills :skills-by-type="$skillsByType"></x-resume-skills>
        @endif
    </div>

    @if($showContactForm)
        <x-contact-form></x-contact-form>
    @endif

</main>

<footer class="site-footer">
    <div class="container">my work my trademark</div>
</footer>
</body>
</html>
