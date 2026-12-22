@extends('portal.layouts.app')

@section('title', 'Mijn bankrekeningen')
@section('header', 'Mijn bankrekeningen')
@section('lead', "Al je rekeningen op één plek. Kies een rekening om geld over te maken of transacties te bekijken.")

@section('actions')
    <dl class="portal-hero-facts">
        <div><dt>Totaal saldo</dt><dd>€ {{ number_format(collect($accounts)->sum('balance'), 2, ',', '.') }}</dd></div>
        <div><dt>Rekeningen</dt><dd>{{ count($accounts) }}</dd></div>
    </dl>
@endsection

@section('content')
    <div class="portal-accounts">
        @forelse ($accounts as $account)
            <a href="{{ route('portal.bank-accounts.show', $account['uuid']) }}"
               @class(['portal-account', 'is-main' => $account['type'] === 'PRIVATE'])>
                <span class="portal-account-top">
                    <span>{{ \App\Support\BankLabels::account($account['type']) }}</span>
                    @if ($account['frozen'])
                        <span class="portal-account-frozen">Bevroren</span>
                    @endif
                </span>
                <span class="portal-account-name">{{ $account['name'] }}</span>
                <strong>€ {{ number_format($account['balance'], 2, ',', '.') }}</strong>
                <span class="portal-account-number">{{ $account['uuid'] }}</span>
            </a>
        @empty
            <div class="portal-card portal-card-body text-sm">Je hebt nog geen bankrekeningen.</div>
        @endforelse
    </div>
@endsection
