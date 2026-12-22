@php($branding = \App\Models\BrandingSetting::current())
<a href="{{ route('site.home') }}" class="site-brand" aria-label="Vunex — home">
    <span class="site-brand-mark site-brand-mark-transition"><img src="{{ $branding->logoUrl() }}" alt="" @class(['omt-pixel' => $branding->isLogoPixelated()])></span>
    <span>Vunex<small>MINECRAFT ROLEPLAY</small></span>
</a>
