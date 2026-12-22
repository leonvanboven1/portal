<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Portaal activeren — {{ config('app.name') }}</title>
    @include('site.partials.theme')
    @include('site.partials.fonts')
    @vite(['resources/css/app.css'])
</head>
<body class="site-auth-page">
    <main class="site-auth-main">
        <div class="site-auth-card">
            <div class="site-auth-card-heading">
                <span class="site-auth-card-mark"><x-heroicon-o-key class="h-5 w-5"/></span>
                <p class="site-section-kicker">EERSTE KEER OPSTARTEN</p>
                <h1>Activeer je portaal</h1>
                <p class="site-auth-subheader">Vul de key in die je bij je portaal hebt gekregen. Dit hoeft maar één keer.</p>
            </div>
            <form method="POST" action="{{ route('activation.store') }}" class="site-auth-form space-y-5">
                @csrf
                <x-portal.input name="key" label="Key" placeholder="XXXX-XXXX-XXXX-XXXX" autocomplete="off" spellcheck="false" autofocus required />
                <button type="submit" class="site-button w-full">Activeren</button>
            </form>
        </div>
    </main>
</body>
</html>
