{{-- Switches between the light and the dark theme, on the website and in the portal alike. --}}
<button type="button" class="site-theme-toggle"
        x-data="{
            dark: document.documentElement.classList.contains('dark'),
            toggle() {
                this.dark = !this.dark;
                localStorage.theme = this.dark ? 'dark' : 'light';
                document.documentElement.classList.toggle('dark', this.dark);
            },
        }"
        @click="toggle" :aria-label="dark ? 'Licht thema' : 'Donker thema'" aria-label="Thema wisselen">
    <x-heroicon-o-moon class="h-5 w-5 dark:hidden"/>
    <x-heroicon-o-sun class="hidden h-5 w-5 dark:block"/>
</button>
