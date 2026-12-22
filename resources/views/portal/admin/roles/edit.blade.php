@extends('portal.layouts.app')

@section('title', 'Rol bewerken')
@section('header', 'Rol bewerken')
@section('back')
    <a href="{{ route('portal.admin.roles.index') }}"><x-heroicon-o-arrow-left class="h-4 w-4"/> Terug naar overzicht</a>
@endsection

@section('content')
    <div class="space-y-6">
        <!-- Edit Role Form -->
        <form action="{{ route('portal.admin.roles.update', $role) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="portal-card">
                <div class="portal-card-head">
                    <h3 class="portal-card-title">Rolinformatie</h3>
                </div>
                <div class="portal-card-body space-y-6">
                    <!-- Name -->
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Naam</label>
                        <input type="text" name="name" id="name" value="{{ old('name', $role->name) }}"
                               class="appearance-none block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white">
                        @error('name')
                            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Description -->
                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Beschrijving</label>
                        <textarea name="description" id="description" rows="3"
                                  class="appearance-none block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white">{{ old('description', $role->description) }}</textarea>
                        @error('description')
                            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    @include('portal.admin.roles.partials.role-type', ['role' => $role])
                </div>
            </div>

            @include('portal.admin.roles.partials.permissions', ['role' => $role])

            <!-- Submit Button -->
            <div class="flex justify-end gap-4">
                <button type="button" 
                        onclick="window.location.href='{{ route('portal.admin.roles.index') }}'"
                        class="portal-button portal-button-secondary">
                    Annuleren
                </button>
                <button type="submit" class="portal-button">
                    <x-heroicon-s-check class="h-4 w-4 mr-2" />
                    Opslaan
                </button>
            </div>
        </form>
    </div>
@endsection 