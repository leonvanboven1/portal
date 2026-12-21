{{-- The portal menu under the site header: a bar with dropdowns on desktop, one panel on mobile. --}}
<nav id="portal-menu" class="portal-nav" :class="{ 'is-open': menuOpen }" aria-label="Portaal">
    @foreach ($navigation as $group)
        @if (count($group['items']) === 1)
            <a href="{{ $group['items'][0]['href'] }}" @class(['portal-nav-item', 'is-current' => $group['active']])
               @if ($group['active']) aria-current="page" @endif>{{ $group['items'][0]['label'] }}</a>
        @else
            <div class="portal-nav-group" x-data="{ open: false }" :class="{ 'is-open': open }"
                 @click.outside="open = false" @focusout="if ($event.relatedTarget && !$el.contains($event.relatedTarget)) open = false"
                 @keydown.escape="if (open) { open = false; $refs.trigger.focus() }">
                <button type="button" x-ref="trigger" @click="open = !open" :aria-expanded="open"
                        @class(['portal-nav-item', 'is-current' => $group['active']])>
                    {{ $group['label'] }}
                    <x-heroicon-o-chevron-down />
                </button>
                <p class="portal-nav-heading">{{ $group['label'] }}</p>
                <div class="portal-nav-menu">
                    @foreach ($group['items'] as $item)
                        <a href="{{ $item['href'] }}" @if ($item['active']) aria-current="page" @endif>
                            <x-dynamic-component :component="'heroicon-o-'.$item['icon']" />
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    @endforeach
</nav>
