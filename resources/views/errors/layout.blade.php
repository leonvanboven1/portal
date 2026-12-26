{{-- Rendered before the session starts (unknown domain, paused portal), so nothing here may use the session. --}}
<!DOCTYPE html>
<html lang="nl" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') — {{ $brand ?? config('app.name', 'OpenMinetopia') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/brand/icon.png') }}">
    @include('site.partials.fonts')
    @vite(['resources/css/app.css'])
    <script>
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark')
        }
    </script>
</head>
<body class="portal-error h-full">
    <div class="flex min-h-full flex-col justify-center px-4 py-12">
        <div class="mx-auto w-full max-w-md animate-omt-rise">
            <span class="omt-hop flex items-center gap-3 text-base font-bold tracking-tight">
                <img src="{{ asset('images/brand/vunex.png') }}" alt="" class="h-12 w-12 animate-omt-land object-contain">
                {{ $brand ?? config('app.name', 'OpenMinetopia') }}
            </span>

            <p class="mt-10 font-mono text-sm font-medium">@yield('code')</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight">@yield('header')</h1>
            <div class="portal-error-text mt-4 space-y-4">
                @yield('content')
            </div>

            <p class="mt-10 portal-error-text border-t pt-6 text-sm">
                @if (\App\Support\Portal::hosted())
                    Een portaal van <a href="https://openminetopia.nl" class="font-semibold hover:underline">OpenMinetopia</a>.
                @else
                    Gemaakt met <a href="https://github.com/OpenMinetopia/portal" class="font-semibold hover:underline">OpenMinetopia Portal</a>.
                @endif
            </p>
        </div>
    </div>
</body>
</html>
