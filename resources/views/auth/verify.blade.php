@extends('portal.layouts.guest')

@section('title', 'Minecraft-account koppelen')
@section('header', 'Koppel je Minecraft-account')
@section('subheader', 'Drie stappen, en je bent klaar.')

@section('content')
    @php($command = '/koppel '.$token)

    <ol class="site-auth-verify-steps">
        <li class="site-auth-verify-step">
            <span class="site-auth-verify-number">1</span>
            <div>
                <h2 class="font-semibold">Start Minecraft</h2>
                <p class="site-auth-verify-detail mt-1">Join de server op <span class="font-mono font-semibold text-gray-900">{{ config('plugin.server_address') }}</span>.</p>
            </div>
        </li>

        <li class="site-auth-verify-step" x-data="{ copied: false }">
            <span class="site-auth-verify-number">2</span>
            <div class="min-w-0 flex-1">
                <h2 class="font-semibold">Typ dit commando in de chat</h2>
                <div class="mt-2 flex">
                    <code class="site-auth-verify-command min-w-0 flex-1 break-all rounded-l-md px-3 py-2.5 font-mono text-sm">{{ $command }}</code>
                    <button type="button"
                            @click="navigator.clipboard.writeText(@js($command)).then(() => { copied = true; setTimeout(() => copied = false, 1500) })"
                            class="site-auth-verify-command relative rounded-r-md border-l border-gray-200 px-3 text-sm font-medium hover:bg-gray-200">
                        Kopieer
                        <span x-show="copied" x-cloak x-transition.opacity
                              class="absolute bottom-full left-1/2 mb-2 -translate-x-1/2 whitespace-nowrap rounded-md bg-gray-900 px-2 py-0.5 text-xs text-white dark:bg-white dark:text-gray-900">Gekopieerd</span>
                    </button>
                </div>
                <p class="site-auth-verify-detail mt-2">Deze code is alleen voor jou. Deel hem niet.</p>
            </div>
        </li>

        <li class="site-auth-verify-step">
            <span class="site-auth-verify-number">3</span>
            <div class="flex-1">
                <h2 class="font-semibold">Controleer de koppeling</h2>
                <p class="site-auth-verify-detail mt-1">Commando uitgevoerd? Klik hieronder.</p>
                <form action="{{ route('minecraft.verify') }}" method="POST" class="mt-3">
                    @csrf
                    <button type="submit" class="site-auth-verify-button w-full rounded-md px-4 py-2.5 font-semibold transition active:translate-y-px">
                        Koppeling controleren
                    </button>
                </form>
            </div>
        </li>
    </ol>

    @if (session('error'))
        <p class="mt-6 rounded-md border-l-4 border-red-600 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-400 dark:bg-red-500/10 dark:text-red-200" role="alert">{{ session('error') }}</p>
    @endif
@endsection
