{{-- The website's header, plus the portal menu, the theme switch and the notifications. --}}
@php($branding = \App\Models\BrandingSetting::current())
<header class="portal-header" x-data="{ menuOpen: false }" @keydown.escape.window="menuOpen = false" @click.outside="menuOpen = false">
    <div class="site-header">
        <a href="{{ route('site.home') }}" class="site-brand" aria-label="Vunex — home">
            <span class="site-brand-mark site-brand-mark-transition"><img src="{{ $branding->logoUrl() }}" alt="" @class(['omt-pixel' => $branding->isLogoPixelated()])></span>
            <span>Vunex<small>MINECRAFT ROLEPLAY</small></span>
        </a>

        @include('site.partials.navigation')

        <div class="portal-actions">
            <button @click="toggleDarkMode" type="button" class="portal-icon-button"
                    :aria-label="darkMode ? 'Licht thema' : 'Donker thema'">
                <x-heroicon-o-moon x-show="!darkMode" class="h-5 w-5" />
                <x-heroicon-o-sun x-show="darkMode" x-cloak class="h-5 w-5" />
            </button>

            @php($unread = auth()->user()->unreadNotifications->count())
            <div class="relative" x-data="{ open: false }" @keydown.escape.window="open = false">
                <button @click="open = !open" class="portal-icon-button relative"
                        :aria-expanded="open">
                    <span class="sr-only">Notificaties{{ $unread ? " ($unread ongelezen)" : '' }}</span>
                    <x-heroicon-o-bell class="h-5 w-5" />
                    @if ($unread > 0)
                        <span class="absolute right-2 top-2 h-2 w-2 rounded-full bg-brand ring-2 ring-white dark:ring-gray-900"></span>
                    @endif
                </button>

                <div x-show="open" x-cloak
                     @click.away="open = false"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     class="omt-notification-menu absolute right-0 z-10 mt-2 w-80 origin-top-right rounded-lg border border-gray-200 bg-white shadow-lg dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                        <h2 class="text-sm font-semibold text-gray-900 dark:text-white">Notificaties</h2>
                        @if ($unread > 0)
                            <form action="{{ route('notifications.mark-all-read') }}" method="POST">
                                @csrf
                                <button type="submit" class="text-sm text-indigo-600 hover:underline dark:text-indigo-400">Alles gelezen</button>
                            </form>
                        @endif
                    </div>

                    <div class="max-h-96 divide-y divide-gray-200 overflow-y-auto dark:divide-gray-700">
                        @forelse (auth()->user()->notifications()->latest()->take(5)->get() as $notification)
                            <div class="flex gap-3 px-4 py-3">
                                <span @class(['mt-1.5 h-2 w-2 shrink-0 rounded-sm', 'bg-brand' => ! $notification->read_at, 'bg-transparent' => $notification->read_at])></span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium text-gray-900 dark:text-white">{{ $notification->data['title'] }}</p>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ $notification->data['message'] }}</p>
                                    <p class="mt-1 text-xs text-gray-500">{{ $notification->created_at->diffForHumans() }}</p>
                                </div>
                            </div>
                        @empty
                            <p class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">Je hebt nog geen notificaties.</p>
                        @endforelse
                    </div>
                </div>
            </div>

            @include('site.partials.account-menu', ['inPortal' => true])

            <button type="button" class="portal-icon-button portal-menu-button" @click="menuOpen = !menuOpen"
                    :aria-expanded="menuOpen" aria-controls="portal-menu">
                <span class="sr-only">Menu</span>
                <x-heroicon-o-bars-3 x-show="!menuOpen" class="h-6 w-6" />
                <x-heroicon-o-x-mark x-show="menuOpen" x-cloak class="h-6 w-6" />
            </button>
        </div>
    </div>

    @include('portal.layouts.partials.navigation')
</header>
