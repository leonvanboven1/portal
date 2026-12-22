{{-- The page title, in the style of the inner pages of the website. Pages can add a back link, a lead and actions. --}}
@php($section = collect($navigation)->firstWhere('active', true)['label'] ?? null)
<section class="portal-hero">
    <div class="min-w-0">
        @hasSection('back')
            <div class="portal-hero-back">@yield('back')</div>
        @else
            <div class="site-section-marker"><span>PORTAAL</span>@if ($section)<i></i> {{ $section }}@endif</div>
        @endif
        <h1>@hasSection('header')@yield('header')@else @yield('title')@endif</h1>
        @hasSection('lead')
            <p class="portal-hero-lead">@yield('lead')</p>
        @endif
    </div>
    @hasSection('actions')
        <div class="portal-hero-actions">@yield('actions')</div>
    @endif
</section>
