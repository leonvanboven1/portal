@extends('portal.layouts.app')

@section('title', 'Overzicht')
@section('header', 'Overzicht')

@php
    $user = auth()->user();
    $canCreateCompany = $user->can('use-companies')
        && app(\App\Services\EducationService::class)->canCreateCompany($user);
    $shortcuts = array_filter([
        $user->can('use-bank') ? ['label' => 'Bankrekeningen', 'detail' => 'Bekijk je saldo en transacties, of maak geld over.', 'href' => route('portal.bank-accounts.index'), 'icon' => 'credit-card'] : null,
        $user->can('use-plots') ? ['label' => 'Mijn plots', 'detail' => 'Bekijk je kavels en beheer wie er mag bouwen.', 'href' => route('portal.plots.index'), 'icon' => 'map'] : null,
        $user->can('use-broker') ? ['label' => 'Makelaar', 'detail' => 'Zoek tussen alle plots die te koop of te huur staan.', 'href' => route('portal.plots.listings.index', ['soort' => 'alles']), 'icon' => 'home-modern'] : null,
        $user->can('request-permits') ? ['label' => 'Vergunningen', 'detail' => 'Vraag een vergunning aan en volg de status.', 'href' => route('portal.permits.index'), 'icon' => 'document-check'] : null,
        $canCreateCompany ? ['label' => 'Bedrijven', 'detail' => 'Beheer je ondernemingen of start een nieuwe.', 'href' => route('portal.companies.index'), 'icon' => 'building-office'] : null,
        $user->can('use-education') ? ['label' => 'Opleidingen', 'detail' => 'Volg je leerroute en ontgrendel nieuwe beroepen.', 'href' => route('portal.education.index'), 'icon' => 'academic-cap'] : null,
    ]);
    $notifications = $user->notifications()->latest()->take(4)->get();
@endphp

@section('hero')
    <section class="omt-dashboard-intro">
        <div class="flex min-w-0 items-center gap-4">
            <div class="omt-dashboard-avatar-wrap">
                <img src="https://mc-heads.net/avatar/{{ $user->minecraft_username }}/64" alt=""
                     class="omt-pixel omt-dashboard-avatar h-16 w-16">
            </div>
            <div class="min-w-0">
                <p class="site-eyebrow"><span></span> JOUW STADSPORTAAL</p>
                <h1 class="omt-welcome-title">Hoi {{ $user->name }}</h1>
                <p class="omt-welcome-subtitle">
                    <span class="font-mono">{{ $user->minecraft_username }}</span>
                    <span @class(['portal-presence', 'is-online' => $user->is_online])>{{ $user->is_online ? 'Online' : 'Offline' }}</span>
                </p>
            </div>
        </div>
        <div class="omt-date-stamp" aria-label="Vandaag">
            <span class="omt-date-day">{{ now()->format('d') }}</span>
            <span class="omt-date-month">{{ ucfirst(now()->translatedFormat('M Y')) }}</span>
        </div>
    </section>
@endsection

@section('content')
    <div @class(['portal-overview', 'has-balance' => $user->can('use-bank')])>
        @can('use-bank')
            <a href="{{ route('portal.bank-accounts.index') }}" class="portal-balance">
                <span class="portal-balance-label">Saldo</span>
                <strong>{{ $user->formatted_balance_with_currency }}</strong>
                <span class="portal-balance-link">Naar je rekeningen <x-heroicon-o-arrow-right class="h-4 w-4"/></span>
            </a>
        @endcan
        <div class="portal-overview-stats">
            <x-portal.stat icon="briefcase" label="Baan">{{ $user->getPrefixAttribute() }}</x-portal.stat>
            <x-portal.stat icon="star" label="Level">{{ $user->level }}</x-portal.stat>
            <x-portal.stat icon="bolt" label="Fitheid">{{ $user->getFitnessAttribute() }}</x-portal.stat>
            @can('use-plots')
                <x-portal.stat icon="map" label="Plots">{{ count($user->getPlotsAttribute()) }}</x-portal.stat>
            @endcan
        </div>
    </div>

    <section class="portal-block" aria-labelledby="shortcuts-title">
        <h2 id="shortcuts-title" class="portal-block-title">Waar wil je heen?</h2>
        @if ($shortcuts)
            <div class="portal-shortcuts">
                @foreach ($shortcuts as $shortcut)
                    <a href="{{ $shortcut['href'] }}" class="portal-shortcut">
                        <span class="portal-chip"><x-dynamic-component :component="'heroicon-o-'.$shortcut['icon']"/></span>
                        <h3>{{ $shortcut['label'] }}</h3>
                        <p>{{ $shortcut['detail'] }}</p>
                        <x-heroicon-o-arrow-up-right class="portal-shortcut-arrow"/>
                    </a>
                @endforeach
            </div>
        @else
            <div class="portal-card portal-card-body text-sm">Er zijn geen onderdelen aan je account gekoppeld.</div>
        @endif
    </section>

    <div class="portal-block portal-columns">
        @if ($educationProgress && $educationProgress['total'])
            @php($percent = (int) round($educationProgress['completed'] / $educationProgress['total'] * 100))
            <section class="portal-card">
                <div class="portal-card-head"><h2 class="portal-card-title">Jouw leerroute</h2></div>
                <div class="portal-card-body">
                    @if ($educationProgress['inProgress'])
                        <p class="font-semibold">{{ $educationProgress['inProgress']['course']->title }}</p>
                        <p class="portal-note">Klaar op {{ $educationProgress['inProgress']['enrollment']->completes_at->format('d-m-Y H:i') }}</p>
                    @endif
                    <p class="portal-note">{{ $educationProgress['completed'] }} van {{ $educationProgress['total'] }} opleidingen afgerond</p>
                    <div class="portal-progress" aria-hidden="true"><span style="width: {{ $percent }}%"></span></div>
                    <a href="{{ $educationProgress['href'] }}" class="portal-button portal-button-secondary mt-5">Bekijk je route</a>
                </div>
            </section>
        @endif

        <section class="portal-card">
            <div class="portal-card-head"><h2 class="portal-card-title">Laatste meldingen</h2></div>
            <ul class="portal-feed">
                @forelse ($notifications as $notification)
                    <li @class(['is-unread' => ! $notification->read_at])>
                        <div class="min-w-0">
                            <p class="font-semibold">{{ $notification->data['title'] }}</p>
                            <p class="portal-note">{{ $notification->data['message'] }}</p>
                        </div>
                        <time datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->diffForHumans() }}</time>
                    </li>
                @empty
                    <li><p class="portal-note">Je hebt nog geen meldingen.</p></li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
