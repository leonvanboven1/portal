<?php

use App\Models\User;
use App\Services\Activation\KeyDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/** Stands in for the external key database; `null` means it does not answer. */
function fakeKeyDatabase(?array $keys): void
{
    app()->instance(KeyDatabase::class, new class($keys) extends KeyDatabase
    {
        public function __construct(private ?array $keys) {}

        public function configured(): bool
        {
            return true;
        }

        public function has(string $hash): bool
        {
            return $this->keys === null
                ? throw new RuntimeException('offline')
                : in_array($hash, array_map(fn ($key) => hash('sha256', $key), $this->keys), true);
        }
    });
}

beforeEach(function () {
    Storage::fake('local');
    Cache::forget('activation');
});

it('shows the key popup on every page and nothing else', function () {
    fakeKeyDatabase(['VUNEX-GOED']);

    foreach (['/', '/login', '/regels'] as $path) {
        $this->get('http://portaal.test'.$path)->assertOk()
            ->assertSee('Activeer je portaal')
            ->assertDontSee('name="password"', false);
    }
    $this->getJson('http://portaal.test/')->assertStatus(503);
    $this->post('http://portaal.test/login')->assertRedirect('http://portaal.test');
});

it('also asks portals that already have users', function () {
    fakeKeyDatabase(['VUNEX-GOED']);

    $this->actingAs(User::create([
        'name' => 'Speler',
        'email' => 'speler@example.com',
        'minecraft_username' => 'Speler',
        'minecraft_uuid' => str_repeat('a', 32),
        'minecraft_plain_uuid' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
        'password' => 'geheim123',
        'token' => 'speler-token',
        'minecraft_verified' => true,
    ]))->get('http://portaal.test/dashboard')->assertSee('Activeer je portaal');
});

it('rejects an unknown key', function () {
    fakeKeyDatabase(['VUNEX-GOED']);

    $this->post('http://portaal.test/activeren', ['key' => 'VUNEX-FOUT'])->assertSessionHasErrors('key');

    Storage::disk('local')->assertMissing('activation.key');
    $this->get('http://portaal.test/')->assertSee('Activeer je portaal');
});

it('keeps a valid key in a file and reads it back after a restart', function () {
    fakeKeyDatabase(['VUNEX-GOED']);

    $this->from('http://portaal.test/regels')->post('http://portaal.test/activeren', ['key' => ' vunex-goed '])
        ->assertRedirect('http://portaal.test/regels');

    expect(Storage::disk('local')->get('activation.key'))->toBe('VUNEX-GOED');

    Cache::forget('activation');
    $this->get('http://portaal.test/')->assertOk()->assertDontSee('Activeer je portaal');
});

it('asks again when the stored key no longer exists', function () {
    Storage::disk('local')->put('activation.key', 'VUNEX-INGETROKKEN');
    fakeKeyDatabase(['VUNEX-GOED']);

    $this->get('http://portaal.test/')->assertSee('Activeer je portaal');
});

it('stays open for an activated portal while the key database is down', function () {
    Storage::disk('local')->put('activation.key', 'VUNEX-GOED');
    fakeKeyDatabase(null);

    $this->get('http://portaal.test/')->assertOk()->assertDontSee('Activeer je portaal');
});

it('does not activate while the key database is down', function () {
    fakeKeyDatabase(null);

    $this->post('http://portaal.test/activeren', ['key' => 'VUNEX-GOED'])->assertSessionHasErrors('key');

    Storage::disk('local')->assertMissing('activation.key');
});
