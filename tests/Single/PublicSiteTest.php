<?php

use App\Models\BrandingSetting;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SiteContent;
use App\Models\SiteChatSetting;
use App\Models\SiteRule;
use App\Models\SiteRuleCategory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

function siteUser(array $permissions = []): User
{
    $minecraftUsername = 'Speler'.Str::random(8);
    $minecraftUuid = (string) Str::uuid();

    $user = User::create([
        'name' => 'Speler',
        'email' => Str::random(8).'@example.com',
        'minecraft_username' => $minecraftUsername,
        'minecraft_uuid' => str_replace('-', '', $minecraftUuid),
        'minecraft_plain_uuid' => $minecraftUuid,
        'password' => Hash::make('geheim123'),
        'token' => Str::random(32),
        'minecraft_verified' => true,
    ]);

    if ($permissions) {
        $role = Role::create(['name' => 'Sitebeheer', 'slug' => 'sitebeheer']);
        $role->permissions()->sync(Permission::whereIn('slug', $permissions)->pluck('id'));
        $user->roles()->attach($role);
    }

    return $user->fresh();
}

it('serves the public website to guests and logged-in users', function () {
    Cache::forget('site.minecraft-status.v1');
    Http::fake([
        '*mcsrvstat.us/*' => Http::response([
            'online' => true,
            'players' => ['online' => 12, 'max' => 100],
        ]),
    ]);

    $this->get('http://portaal.test/')
        ->assertOk()
        ->assertSee('Vunex')
        ->assertSee('Jouw verhaal begint hier.')
        ->assertSee('Wat maakt Vunex uniek?')
        ->assertSee('Hoe begin je jouw avontuur?')
        ->assertSee('Start Minecraft')
        ->assertSee('Bouw je welvaart')
        ->assertSee('play.vunex.nl')
        ->assertSee('12 spelers online')
        ->assertSee(route('site.rules'))
        ->assertSee('Account maken')
        ->assertSee(route('login'));

    $user = siteUser();

    $this->actingAs($user)->get('http://portaal.test/')
        ->assertOk()
        ->assertSee($user->minecraft_username)
        ->assertSee('Mijn gegevens')
        ->assertSee(route('account.edit'))
        ->assertSee('Naar het panel')
        ->assertSee('Uitloggen')
        ->assertSee('mc-heads.net/avatar/'.$user->minecraft_username.'/40');

    $this->actingAs($user)->get('http://portaal.test/regels')
        ->assertOk()
        ->assertSee('Mijn gegevens')
        ->assertSee(route('account.edit'));
});

it('lets a signed-in user update email and password without changing their Minecraft username', function () {
    $user = siteUser();
    $minecraftUsername = $user->minecraft_username;

    $this->get('http://portaal.test/account')
        ->assertRedirect(route('login'));

    $this->actingAs($user)
        ->get('http://portaal.test/account')
        ->assertOk()
        ->assertSee($user->email)
        ->assertSee($minecraftUsername)
        ->assertDontSee('name="minecraft_username"', false);

    $this->put('http://portaal.test/account/email', [
        'email' => 'nieuw@example.com',
        'email_current_password' => 'geheim123',
    ])->assertSessionHas('success', 'Je e-mailadres is bijgewerkt.');

    expect($user->fresh()->email)->toBe('nieuw@example.com')
        ->and($user->fresh()->minecraft_username)->toBe($minecraftUsername);

    $this->put('http://portaal.test/account/password', [
        'current_password' => 'verkeerd',
        'password' => 'nieuwgeheim456',
        'password_confirmation' => 'nieuwgeheim456',
    ])->assertSessionHasErrors('current_password');

    $this->put('http://portaal.test/account/password', [
        'current_password' => 'geheim123',
        'password' => 'nieuwgeheim456',
        'password_confirmation' => 'nieuwgeheim456',
    ])->assertSessionHas('success', 'Je wachtwoord is bijgewerkt.');

    expect(Hash::check('nieuwgeheim456', $user->fresh()->password))->toBeTrue()
        ->and($user->fresh()->minecraft_username)->toBe($minecraftUsername);
});

it('uses the uploaded appearance logo across the public website', function () {
    Storage::fake('public');
    Cache::forget('site.minecraft-status.v1');
    Http::fake(['*mcsrvstat.us/*' => Http::response(['online' => false])]);
    $path = UploadedFile::fake()->image('vunex-logo.png')->store('branding', 'public');
    $branding = BrandingSetting::create([
        'accent_color' => BrandingSetting::DEFAULT_ACCENT,
        'logo_path' => $path,
        'logo_pixelated' => false,
    ]);
    $logoUrl = route('branding.logo', ['v' => $branding->updated_at->timestamp]);

    $this->get('http://portaal.test/')
        ->assertOk()
        ->assertSee($logoUrl);

    $this->get('http://portaal.test/regels')
        ->assertOk()
        ->assertSee($logoUrl);

    $this->get($logoUrl)->assertOk();
});

it('lets only settings managers update public website content', function () {
    $this->actingAs(siteUser())
        ->put('http://portaal.test/portal/admin/settings/site-content', [
            'hero_title' => 'Welkom in Westerdam',
            'hero_text' => 'Een verhaal voor iedereen.',
            'about_title' => 'Over onze stad',
            'about_text' => 'Bouw mee aan de stad.',
        ])
        ->assertForbidden();

    $admin = siteUser(['manage-settings']);

    $this->actingAs($admin)
        ->get('http://portaal.test/portal/admin/settings')
        ->assertOk()
        ->assertSee('Openbare website')
        ->assertSee('Terug naar de Vunex-website')
        ->assertSee(route('site.home'), false)
        ->assertSee('Afbeeldingen openbare website')
        ->assertSee('Spelregels beheren');

    $this->put('http://portaal.test/portal/admin/settings/site-content', [
        'hero_title' => 'Welkom in Westerdam',
        'hero_text' => 'Een verhaal voor iedereen.',
        'about_title' => 'Over onze stad',
        'about_text' => 'Bouw mee aan de stad.',
    ])->assertSessionHas('success', 'De inhoud van de website is bijgewerkt.');
});

it('lets settings managers customize website colors and calls to action safely', function () {
    $admin = siteUser(['manage-settings']);

    $this->actingAs($admin)
        ->put('http://portaal.test/portal/admin/settings/site-content', [
            'hero_title' => 'Welkom in Westerdam',
            'hero_text' => 'Een verhaal voor iedereen.',
            'about_title' => 'Over onze stad',
            'about_text' => 'Bouw mee aan de stad.',
            'site_primary_color' => '#244737',
            'site_accent_color' => '#e1aa82',
            'primary_cta_label' => 'Bekijk Discord',
            'primary_cta_url' => 'https://discord.vunex.nl',
            'secondary_cta_label' => 'Lees de regels',
            'secondary_cta_url' => '/regels',
            'discord_url' => 'https://discord.vunex.nl',
            'instagram_url' => 'https://instagram.com/vunex',
            'youtube_url' => null,
        ])->assertSessionHas('success', 'De inhoud van de website is bijgewerkt.');

    expect(SiteContent::current()->site_primary_color)->toBe('#244737')
        ->and(SiteContent::current()->primary_cta_url)->toBe('https://discord.vunex.nl');

    $this->put('http://portaal.test/portal/admin/settings/site-content', [
        'hero_title' => 'Welkom in Westerdam',
        'hero_text' => 'Een verhaal voor iedereen.',
        'about_title' => 'Over onze stad',
        'about_text' => 'Bouw mee aan de stad.',
        'primary_cta_label' => 'Onveilige link',
        'primary_cta_url' => 'javascript:alert(1)',
    ])->assertSessionHasErrors('primary_cta_url');
});

it('stores Discord livechat webhooks encrypted and only accepts Discord webhook URLs', function () {
    $admin = siteUser(['manage-settings']);
    $webhookUrl = 'https://discord.com/api/webhooks/123456789/secret-token';

    $this->actingAs($admin)
        ->put('http://portaal.test/portal/admin/settings/site-chat', ['webhook_url' => $webhookUrl])
        ->assertSessionHas('success', 'De livechat-instellingen zijn bijgewerkt.');

    expect(SiteChatSetting::current()->webhook_url)->toBe($webhookUrl)
        ->and(SiteChatSetting::query()->toBase()->value('webhook_url'))->not->toBe($webhookUrl);

    $this->put('http://portaal.test/portal/admin/settings/site-chat', [
        'webhook_url' => 'https://example.com/api/webhooks/123/secret',
    ])->assertSessionHasErrors('webhook_url');
});

it('escapes public website rules when rendering them', function () {
    $category = new SiteRuleCategory(['name' => 'Algemeen']);
    $category->setRelation('rules', collect([
        new SiteRule(['title' => 'Veiligheid', 'body' => "<script>alert('x')</script>"]),
    ]));
    $html = view('site.rules', [
        'categories' => collect([$category]),
        'content' => new SiteContent(),
        'branding' => new BrandingSetting(),
    ])->render();

    expect($html)
        ->toContain('Veiligheid')
        ->toContain('&lt;script&gt;alert(&#039;x&#039;)&lt;/script&gt;')
        ->not->toContain("<script>alert('x')</script>");
});

it('lets settings managers create rule categories and rules for the separate rules page', function () {
    $this->actingAs(siteUser())
        ->post('http://portaal.test/portal/admin/settings/site-rules/categories', ['name' => 'Algemeen'])
        ->assertForbidden();

    $admin = siteUser(['manage-settings']);
    $this->actingAs($admin)
        ->post('http://portaal.test/portal/admin/settings/site-rules/categories', ['name' => 'Roleplay'])
        ->assertSessionHas('success', 'De regelcategorie is toegevoegd.');

    $category = SiteRuleCategory::where('name', 'Roleplay')->firstOrFail();
    $this->post("http://portaal.test/portal/admin/settings/site-rules/categories/{$category->id}/rules", [
        'title' => 'Speel eerlijk',
        'body' => 'Houd je aan de afspraken van de stad.',
    ])->assertSessionHas('success', 'De regel is toegevoegd.');

    $siteRule = SiteRule::firstOrFail();
    $this->put("http://portaal.test/portal/admin/settings/site-rules/{$siteRule->id}", [
        'title' => 'Speel eerlijk',
        'body' => 'Respecteer de afspraken van de stad.',
    ])->assertSessionHas('success', 'De regel is bijgewerkt.');

    $this->get('http://portaal.test/regels')
        ->assertOk()
        ->assertSee('De spelregels')
        ->assertSee('Roleplay')
        ->assertSee('Speel eerlijk')
        ->assertSee('Respecteer de afspraken van de stad.');
});

it('lets settings managers remove a homepage photo', function () {
    Storage::fake('public');
    $admin = siteUser(['manage-settings']);
    $path = 'site/'.Str::uuid().'.png';
    Storage::disk('public')->put($path, 'test image');
    SiteContent::current()->update(['hero_image_path' => $path]);

    $this->actingAs($admin)
        ->post('http://portaal.test/portal/admin/settings/site-images', ['remove_hero_image' => '1'])
        ->assertSessionHas('success', 'De afbeeldingen van de website zijn bijgewerkt.');

    expect(SiteContent::current()->hero_image_path)->toBeNull();
});
