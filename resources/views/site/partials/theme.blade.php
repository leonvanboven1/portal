{{-- The colours an admin picked for the website, and the visitor's light or dark theme before anything is drawn. --}}
<script>
    document.documentElement.classList.toggle('dark', localStorage.theme === 'dark'
        || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches));
</script>
@php($siteThemeContent = $content ?? \App\Models\SiteContent::current())
<style>
    .site-page.site-page, .site-auth-page.site-auth-page, .site-portal.site-portal {
        --site-green: {{ $siteThemeContent->primarySiteColor() }};
        --site-copper: {{ $siteThemeContent->accentSiteColor() }};
        --site-green-text: {{ $siteThemeContent->primarySiteTextColor() }};
        --site-copper-text: {{ $siteThemeContent->accentSiteTextColor() }};
    }
</style>
