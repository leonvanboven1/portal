@extends('portal.layouts.app')

@section('title', 'Rollen')
@section('header', 'Rollen')
@section('lead', "Bepaal wie wat mag. Een speler kan meerdere rollen hebben.")

@section('content')
    <div class="space-y-6">
        <!-- Stats Overview -->
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <!-- Total Roles -->
            <x-portal.stat icon="key" label="Totaal Rollen">{{ number_format($stats['total']) }}</x-portal.stat>

            <!-- Admin Roles -->
            <x-portal.stat icon="shield-check" label="Admin Rollen">{{ number_format($stats['admin_roles']) }}</x-portal.stat>
        </div>

        <!-- Roles Table -->
        <div class="portal-card">
            <div class="portal-card-head">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="portal-card-title">Rollen</h3>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Beheer alle rollen en hun permissies</p>
                    </div>
                    <div>
                        <a href="{{ route('portal.admin.roles.create') }}"
                           class="portal-button">
                            <x-heroicon-s-plus class="h-4 w-4 mr-2" />
                            Nieuwe rol
                        </a>
                    </div>
                </div>
            </div>

            <div class="flow-root">
                <div class="-mx-4 -my-2 overflow-x-auto sm:-mx-6 lg:-mx-8">
                    <div class="inline-block min-w-full py-2 align-middle sm:px-6 lg:px-8">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead>
                                <tr class="bg-gray-50 dark:bg-gray-800/50">
                                    <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 sm:pl-3">Naam</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Type</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Gebruikers</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Beschrijving</th>
                                    <th scope="col" class="relative py-3.5 pl-3 pr-4 sm:pr-3">
                                        <span class="sr-only">Acties</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @forelse($roles as $role)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors duration-150">
                                        <td class="whitespace-nowrap py-4 pl-4 pr-3 sm:pl-3">
                                            <div class="flex items-center gap-x-4">
                                                <div class="h-8 w-8 flex-shrink-0 rounded-lg {{ $role->is_admin ? 'bg-red-100 dark:bg-red-500/10' : 'bg-green-100 dark:bg-green-500/10' }} flex items-center justify-center">
                                                    @if($role->is_admin)
                                                        <x-heroicon-s-shield-check class="h-5 w-5 text-red-600 dark:text-red-400" />
                                                    @else
                                                        <x-heroicon-s-puzzle-piece class="h-5 w-5 text-green-600 dark:text-green-400" />
                                                    @endif
                                                </div>
                                                <div>
                                                    <div class="font-medium text-gray-900 dark:text-white">{{ $role->name }}</div>
                                                    <div class="text-sm text-gray-500 dark:text-gray-400">{{ $role->slug }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm">
                                            @if($role->is_admin)
                                                <span class="inline-flex items-center rounded-md bg-red-50 px-2 py-1 text-xs font-medium text-red-700 ring-1 ring-inset ring-red-600/20 dark:bg-red-400/10 dark:text-red-400 dark:ring-red-400/20">
                                                    Admin
                                                </span>
                                            @else
                                                <span class="inline-flex items-center rounded-md bg-gray-50 px-2 py-1 text-xs font-medium text-gray-700 ring-1 ring-inset ring-gray-600/20 dark:bg-gray-400/10 dark:text-gray-400 dark:ring-gray-400/20">
                                                    Rol
                                                </span>
                                            @endif
                                            @if($role->is_default)
                                                <span class="ml-1 inline-flex items-center rounded-md bg-blue-50 px-2 py-1 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-600/20 dark:bg-blue-400/10 dark:text-blue-400 dark:ring-blue-400/20">
                                                    Standaardrol
                                                </span>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500 dark:text-gray-400">
                                            {{ $role->users_count }} gebruikers
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500 dark:text-gray-400">
                                            {{ Str::limit($role->description, 50) }}
                                        </td>
                                        <td class="relative whitespace-nowrap py-4 pl-3 pr-4 text-right text-sm font-medium sm:pr-3">
                                            <div class="flex items-center justify-end gap-4">
                                                @if($role->canBeGrantedBy(auth()->user()))
                                                <a href="{{ route('portal.admin.roles.edit', $role) }}"
                                                   class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300">
                                                    Bewerken<span class="sr-only">, {{ $role->name }}</span>
                                                </a>
                                                @endif
                                                @if($role->slug !== 'admin' && $role->canBeGrantedBy(auth()->user()))
                                                    <form action="{{ route('portal.admin.roles.destroy', $role) }}" method="POST"
                                                          onsubmit="return confirm({{ Js::from('Weet je zeker dat je de rol '.$role->name.' wilt verwijderen? '.$role->users_count.' gebruiker(s) verliezen deze rol.') }})">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300">
                                                            Verwijderen<span class="sr-only">, {{ $role->name }}</span>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-3 py-8 text-center">
                                            <div class="flex flex-col items-center">
                                                <x-heroicon-o-key class="h-12 w-12 text-gray-400 dark:text-gray-500" />
                                                <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">Geen rollen</h3>
                                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Er zijn nog geen rollen aangemaakt.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Pagination -->
            @if($roles->hasPages())
                <div class="border-t border-gray-200 dark:border-gray-700 px-4 py-3 sm:px-6">
                    {{ $roles->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection 