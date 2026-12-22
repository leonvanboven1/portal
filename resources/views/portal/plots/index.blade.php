@extends('portal.layouts.app')

@section('title', 'Mijn plots')
@section('header', 'Mijn plots')
@section('lead', "De plots waarvan je eigenaar of lid bent. Eigen plots kun je hier verkopen of verhuren.")

@section('content')
    @php
        $selectable = collect($plots)->where('permission', 'OWNER')->pluck('name')->values();
        $bulk = auth()->user()->can('use-broker') && $selectable->isNotEmpty();
    @endphp
    <div class="space-y-6">
        <!-- Stats Overview -->
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <!-- Total Plots -->
            <x-portal.stat icon="map" label="Totale plots">{{ count($plots) }}</x-portal.stat>
        </div>

        <!-- Plots Table -->
        <form method="GET" action="{{ route('portal.plots.bulk.create') }}" x-data="{
                  selected: [],
                  all: @js($selectable),
                  lastClickedIndex: null,
                  togglePlot(event, name) {
                      const index = this.all.indexOf(name);
                      const shouldSelect = !event.target.checked;

                      if (event.shiftKey && this.lastClickedIndex !== null) {
                          const start = Math.min(this.lastClickedIndex, index);
                          const end = Math.max(this.lastClickedIndex, index);
                          const range = this.all.slice(start, end + 1);
                          this.selected = [...new Set([...this.selected, ...range])];
                      } else {
                          this.selected = shouldSelect
                              ? [...new Set([...this.selected, name])]
                              : this.selected.filter((plot) => plot !== name);
                          this.lastClickedIndex = index;
                      }
                  },
                  toggleAll(event) {
                      this.selected = event.target.checked ? [...this.all] : [];
                      this.lastClickedIndex = null;
                  }
              }"
              class="portal-card">
            <div class="portal-card-head flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="portal-card-title">Plots</h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Overzicht van al je plots{{ $bulk ? '. Selecteer plots waarvan je eigenaar bent om ze samen te verkopen of te verhuren.' : '' }}
                    </p>
                    @if($bulk)
                        <p class="omt-selection-hint mt-2">Klik een plot aan. Houd <kbd>Shift</kbd> ingedrukt en klik een ander plot om de tussenliggende reeks te selecteren.</p>
                    @endif
                </div>
                @if($bulk)
                    <button type="submit" x-show="selected.length" x-cloak
                            class="portal-button">
                        <x-heroicon-m-squares-plus class="h-4 w-4"/>
                        <span x-text="selected.length + (selected.length === 1 ? ' plot' : ' plots') + ' op de markt zetten'"></span>
                    </button>
                @endif
            </div>

            <div class="flow-root">
                <div class="-mx-4 -my-2 overflow-x-auto sm:-mx-6 lg:-mx-8">
                    <div class="inline-block min-w-full py-2 align-middle sm:px-6 lg:px-8">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead>
                                <tr class="bg-gray-50 dark:bg-gray-800/50">
                                    @if($bulk)
                                        <th scope="col" class="w-10 py-3.5 pl-4 sm:pl-3">
                                            <input type="checkbox" aria-label="Alle eigen plots selecteren"
                                                   :checked="all.length && selected.length === all.length"
                                                  @change="toggleAll($event)"
                                                   class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700">
                                        </th>
                                    @endif
                                    <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400 sm:pl-3">Naam</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Type</th>
                                    <th scope="col" class="px-3 py-3.5 text-left text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Locatie</th>
                                    <th scope="col" class="relative py-3.5 pl-3 pr-4 sm:pr-3">
                                        <span class="sr-only">Acties</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @forelse($plots as $plot)
                                    <tr class="omt-plot-row" :class="{ 'omt-plot-row-selected': selected.includes(@js($plot['name'])) }">
                                        @if($bulk)
                                            <td class="w-10 py-4 pl-4 sm:pl-3">
                                                @if($plot['permission'] === 'OWNER')
                                                       <input type="checkbox" name="plots[]" value="{{ $plot['name'] }}"
                                                           :checked="selected.includes(@js($plot['name']))"
                                                           @click.prevent="togglePlot($event, @js($plot['name']))"
                                                           aria-label="{{ $plot['name'] }} selecteren"
                                                           class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700">
                                                @endif
                                            </td>
                                        @endif
                                        <td class="whitespace-nowrap py-4 pl-4 pr-3 text-sm sm:pl-3">
                                            <div class="font-medium">
                                                <a href="{{ route('portal.plots.show', $plot['name']) }}" 
                                                   class="text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400">
                                                    {{ $plot['name'] }}
                                                </a>
                                            </div>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm">
                                            <span @class([
                                                'inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset',
                                                'bg-blue-50 text-blue-700 ring-blue-600/20 dark:bg-blue-500/10 dark:text-blue-400 dark:ring-blue-500/20' => $plot['permission'] === 'OWNER',
                                                'bg-gray-50 text-gray-700 ring-gray-600/20 dark:bg-gray-500/10 dark:text-gray-400 dark:ring-gray-500/20' => $plot['permission'] === 'MEMBER',
                                            ])>
                                                {{ $plot['permission'] === 'OWNER' ? 'Eigenaar' : 'Lid' }}
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500 dark:text-gray-400">
                                            {{ $plot['location']['min']['x'] }}, {{ $plot['location']['min']['z'] }}
                                        </td>
                                        <td class="whitespace-nowrap py-4 pl-3 pr-4 text-right text-sm font-medium sm:pr-3">
                                            <a href="{{ route('portal.plots.show', $plot['name']) }}"
                                               class="portal-button portal-button-secondary">
                                                <x-heroicon-s-eye class="w-4 h-4"/>
                                                Bekijken
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-3 py-8 text-center">
                                            <div class="flex flex-col items-center">
                                                <x-heroicon-o-map class="h-12 w-12 text-gray-400 dark:text-gray-500"/>
                                                <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">Geen plots</h3>
                                                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Je hebt nog geen plots.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endsection