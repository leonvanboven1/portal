<?php

use App\Models\BrandingSetting;
use App\Models\SiteContent;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Cache::flush();
    Http::fake(['*mcsrvstat.us/*' => Http::response(['online' => false])]);
});

it('treats the default colours as not chosen', function () {
    expect((new BrandingSetting())->surfaceColor())->toBeNull()
        ->and((new BrandingSetting(['sidebar_color' => strtoupper(BrandingSetting::DEFAULT_SIDEBAR)]))->surfaceColor())->toBeNull()
        ->and((new BrandingSetting(['sidebar_color' => '#112233']))->surfaceColor())->toBe('#112233')
        ->and((new SiteContent(['site_primary_color' => SiteContent::DEFAULT_PRIMARY]))->customPrimaryColor())->toBeNull()
        ->and((new SiteContent(['site_primary_color' => '#112233']))->customPrimaryColor())->toBe('#112233')
        ->and((new SiteContent(['site_primary_color' => 'red;}']))->customPrimaryColor())->toBeNull();
});

it('lets an admin switch the website and the portal to the neutral look and back', function () {
    SiteContent::current()->update(['site_primary_color' => '#112233']);
    $admin = siteUser(['manage-appearance']);

    $this->get('http://portaal.test/')->assertDontSee('theme-neutral')->assertSee('--site-primary: #112233', false);

    $form = ['accent_color' => '#445566', 'sidebar_color' => '#223344'];
    $this->actingAs($admin)
        ->put('http://portaal.test/portal/admin/appearance', $form + ['theme' => 'neutral'])
        ->assertSessionHas('success');

    foreach (['/', '/regels', '/portal/admin/appearance'] as $page) {
        $this->get('http://portaal.test'.$page)->assertOk()
            ->assertSee('class="theme-neutral"', false)
            ->assertDontSee('--site-primary: #112233', false)
            ->assertDontSee('--omt-rail: #223344', false);
    }

    // Own colours are kept for when the Vunex look comes back.
    $this->put('http://portaal.test/portal/admin/appearance', $form + ['theme' => 'vunex']);
    $this->get('http://portaal.test/portal/admin/appearance')
        ->assertDontSee('class="theme-neutral"', false)
        ->assertSee('--site-primary: #112233', false)
        ->assertSee('--omt-rail: #223344', false);
});

it('refuses an unknown look', function () {
    $this->actingAs(siteUser(['manage-appearance']))
        ->put('http://portaal.test/portal/admin/appearance', ['theme' => 'groen', 'accent_color' => '#445566'])
        ->assertSessionHasErrors('theme');
});
