@php($footerContent = $content ?? \App\Models\SiteContent::current())
<footer class="site-footer">
    <a href="{{ route('site.home') }}" class="site-brand site-brand-footer">
        <span class="site-brand-mark">
            <img src="{{ \App\Models\BrandingSetting::current()->logoUrl() }}" alt="" @class(['omt-pixel' => \App\Models\BrandingSetting::current()->isLogoPixelated()])>
        </span>
        <span>Vunex<small>MINECRAFT ROLEPLAY</small></span>
    </a>
    <div class="site-footer-information">
        <strong>Informatie</strong>
        <span>Vunex is niet verbonden met Mojang AB of Microsoft. Alle Minecraft handelsmerken zijn eigendom van Mojang Studios.</span>
    </div>
    <div class="site-footer-links">
        @foreach([
            'discord_url' => 'Discord',
            'instagram_url' => 'Instagram',
            'youtube_url' => 'YouTube',
        ] as $field => $label)
            @if(filled($footerContent->{$field}))
                <a class="site-footer-discord" href="{{ $footerContent->{$field} }}" target="_blank" rel="noopener noreferrer">
                    @if($field === 'discord_url')<x-heroicon-o-chat-bubble-left-right class="h-4 w-4"/>@endif
                    {{ $field === 'discord_url' ? 'Join de Discord' : $label }}
                    <x-heroicon-o-arrow-up-right class="h-3.5 w-3.5"/>
                </a>
            @endif
        @endforeach
    </div>
</footer>
@if ($withChat ?? true)
    @include('site.partials.chat-widget')
@endif
