{{-- The portal menu: a column on the left, and a drawer on small screens. Every group starts open; one that is closed stays so until the visit ends. --}}
<div class="portal-sidebar-backdrop" x-show="menuOpen" x-cloak x-transition.opacity @click="menuOpen = false"></div>
<aside id="portal-menu" class="portal-sidebar" :class="{ 'is-open': menuOpen }">
    <div class="portal-sidebar-top">
        @include('portal.layouts.partials.brand')
        <button type="button" class="portal-icon-button portal-menu-button" @click="menuOpen = false">
            <span class="sr-only">Menu sluiten</span>
            <x-heroicon-o-x-mark class="h-6 w-6"/>
        </button>
    </div>
    <nav class="portal-nav" aria-label="Portaal"
         x-init="$el.querySelector('[aria-current]')?.scrollIntoView({ block: 'nearest' })">
        @foreach ($navigation as $group)
            @if (count($group['items']) === 1 && $loop->first)
                @include('portal.layouts.partials.navigation-link', ['item' => $group['items'][0]])
            @else
                <div class="portal-nav-group" x-data="{
                        key: @js('menu:'.$group['label']),
                        open: true,
                        init() { this.open = @js($group['active']) || sessionStorage[this.key] !== 'closed' },
                        toggle() {
                            this.open = !this.open;
                            sessionStorage[this.key] = this.open ? 'open' : 'closed';
                        },
                    }">
                    <button type="button" class="portal-nav-heading" @click="toggle" :aria-expanded="open">
                        {{ $group['label'] }}
                        <x-heroicon-o-chevron-down/>
                    </button>
                    <div x-show="open">
                        @foreach ($group['items'] as $item)
                            @include('portal.layouts.partials.navigation-link')
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </nav>
</aside>
