{{-- The look an admin picked for the website and the portal, and the visitor's light or dark theme before anything is drawn. --}}
@php
    $look = \App\Models\BrandingSetting::current();
    $lookContent = $content ?? \App\Models\SiteContent::current();
@endphp
<script>
    document.documentElement.classList.toggle('dark', localStorage.theme === 'dark'
        || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches));
</script>
<meta name="theme-color" content="{{ $look->isNeutral() ? '#f5f5f6' : '#f8f5ee' }}">
<link rel="icon" href="{{ $look->logo_path ? $look->logoUrl() : asset('images/brand/icon.png') }}">
<link rel="apple-touch-icon" href="{{ $look->logo_path ? $look->logoUrl() : asset('images/brand/icon.png') }}">
{{-- Own colours replace those of the Vunex look; the neutral look ignores them. --}}
@unless ($look->isNeutral())
    <style>
        :root:root {
            @if ($color = $lookContent->customPrimaryColor())
                --site-primary: {{ $color }};
                --site-primary-text: {{ $lookContent->contrastingTextColor($color) }};
            @endif
            @if ($color = $lookContent->customAccentColor())
                --site-accent: {{ $color }};
                --site-accent-text: {{ $lookContent->contrastingTextColor($color) }};
                --omt-lime: {{ $color }};
            @endif
            @if ($look->hasCustomAccent())
                @foreach ($look->palette() as $shade => $channels)
                    --accent-{{ $shade }}: {{ $channels }};
                @endforeach
            @endif
            @if ($color = $look->surfaceColor())
                --omt-rail: {{ $color }};
                --omt-rail-soft: color-mix(in srgb, {{ $color }} 82%, white 18%);
            @endif
        }
    </style>
@endunless
