@php($siteThemeContent = $content ?? \App\Models\SiteContent::current())
<style>
    .site-page.site-page, .site-auth-page.site-auth-page {
        --site-green: {{ $siteThemeContent->primarySiteColor() }};
        --site-copper: {{ $siteThemeContent->accentSiteColor() }};
        --site-green-text: {{ $siteThemeContent->primarySiteTextColor() }};
        --site-copper-text: {{ $siteThemeContent->accentSiteTextColor() }};
    }
</style>
