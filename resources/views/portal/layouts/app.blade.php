@php($navigation = \App\Support\PortalNavigation::for(auth()->user()))
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Overzicht') — {{ config('app.name', 'Minetopia Panel') }}</title>

    @unless (\App\Models\BrandingSetting::current()->logo_path)
        <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
        <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    @endunless
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <meta name="theme-color" content="#f5f4ef">

    @include('site.partials.fonts')

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('site.partials.theme', ['content' => null])
    @include('portal.layouts.partials.branding')
</head>
<body class="omt-app site-portal" x-data="{ menuOpen: false }" @keydown.escape.window="menuOpen = false">
    @if (auth()->user()->can('manage-live-chat'))
        @push('scripts')
            <script>
                (() => {
                    const url = @js(route('portal.admin.live-chat.presence', [], false));
                    const token = document.querySelector('meta[name="csrf-token"]').content;
                    const heartbeat = async () => {
                        if (document.visibilityState !== 'visible') return;
                        try {
                            const response = await fetch(url, {
                                method: 'POST',
                                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token },
                            });
                            if (!response.ok) console.error('Livechat-aanwezigheid kon niet worden bijgewerkt.');
                        } catch (error) {
                            console.error('Livechat-aanwezigheid kon niet worden bijgewerkt.', error);
                        }
                    };
                    heartbeat();
                    window.setInterval(heartbeat, 25000);
                })();
            </script>
        @endpush
    @endif
    @include('portal.layouts.partials.navigation')

    <div class="portal-frame">
        @include('portal.layouts.partials.header')

        <main>
            @hasSection('hero')
                @yield('hero')
            @else
                @include('portal.layouts.partials.page-hero')
            @endif

            <div class="omt-main-content">
                <div class="animate-omt-rise">
                    @yield('content')
                </div>
            </div>
        </main>

        @include('site.partials.footer', ['content' => null, 'withChat' => false])
    </div>

    @stack('scripts')
    <x-notification/>
</body>
</html>
