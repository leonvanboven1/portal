{{-- The page title, in the style of the inner pages of the website. --}}
@php
    $headerContent = trim($__env->yieldContent('header'));
    $pageTitle = trim($__env->yieldContent('title', 'Overzicht'));
    $hasCustomHeader = str_contains($headerContent, '<');
    $headerHasTitle = preg_match('/<h[1-6]\b/i', $headerContent) === 1;
    $pageHeading = $hasCustomHeader ? $pageTitle : ($headerContent ?: $pageTitle);
    $pageHeading = trim(preg_replace('/\s+/', ' ', strip_tags($pageHeading)));
    $section = collect($navigation)->firstWhere('active', true)['label'] ?? null;
@endphp
<section class="portal-hero">
    <div class="site-section-marker"><span>PORTAAL</span>@if ($section)<i></i> {{ $section }}@endif</div>
    @if ($hasCustomHeader)
        <div class="portal-hero-custom">{!! $headerContent !!}</div>
    @endif
    @unless ($headerHasTitle)
        <h1>{!! $pageHeading !!}</h1>
    @endunless
</section>
