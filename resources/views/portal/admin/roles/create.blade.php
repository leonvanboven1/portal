@extends('portal.layouts.app')

@section('title', 'Nieuwe rol')
@section('header', 'Nieuwe rol')
@section('back')
    <a href="{{ route('portal.admin.roles.index') }}"><x-heroicon-o-arrow-left class="h-4 w-4"/> Terug naar overzicht</a>
@endsection

@section('content')
    <div class="space-y-6">
        <!-- Create Role Form -->
        <form action="{{ route('portal.admin.roles.store') }}" method="POST" class="space-y-6">
            @csrf

            <div class="portal-card">
                <div class="portal-card-head">
                    <h3 class="portal-card-title">Rolinformatie</h3>
                </div>
                <div class="portal-card-body space-y-6">
                    <!-- Name -->
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Naam</label>
                        <input type="text" name="name" id="name" value="{{ old('name') }}"
                               class="appearance-none block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white">
                        @error('name')
                            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Slug -->
                    <div>
                        <label for="slug" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Slug</label>
                        <input type="text" name="slug" id="slug" value="{{ old('slug') }}"
                               class="appearance-none block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white">
                        @error('slug')
                            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Description -->
                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Beschrijving</label>
                        <textarea name="description" id="description" rows="3"
                                  class="appearance-none block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md shadow-sm placeholder-gray-400 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm dark:bg-gray-700 dark:text-white">{{ old('description') }}</textarea>
                        @error('description')
                            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    @include('portal.admin.roles.partials.role-type', ['role' => null])
                </div>
            </div>

            @include('portal.admin.roles.partials.permissions', ['role' => null])

            <!-- Submit Button -->
            <div class="flex justify-end">
                <button type="submit" class="portal-button">
                    <x-heroicon-s-check class="h-4 w-4 mr-2" />
                    Rol aanmaken
                </button>
            </div>
        </form>
    </div>
@endsection 