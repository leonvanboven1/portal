<?php

use App\Services\Activation\KeyDatabase;
use Illuminate\Support\Facades\DB;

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

beforeEach(fn () => DB::table('portal_activations')->delete());

it('asks for a key on every page until the portal is activated', function () {
    fakeKeyDatabase(['VUNEX-GOED']);

    foreach (['/', '/login', '/regels'] as $path) {
        $this->get('http://portaal.test'.$path)->assertRedirect('http://portaal.test/activeren');
    }
    $this->get('http://portaal.test/activeren')->assertOk()->assertSee('Activeer je portaal');
});

it('rejects an unknown key', function () {
    fakeKeyDatabase(['VUNEX-GOED']);

    $this->post('http://portaal.test/activeren', ['key' => 'VUNEX-FOUT'])->assertSessionHasErrors('key');

    expect(DB::table('portal_activations')->count())->toBe(0);
    $this->get('http://portaal.test/')->assertRedirect('http://portaal.test/activeren');
});

it('opens the portal for good after a valid key', function () {
    fakeKeyDatabase(['VUNEX-GOED']);

    $this->post('http://portaal.test/activeren', ['key' => ' vunex-goed '])->assertRedirect('http://portaal.test');

    // The key database is no longer needed.
    fakeKeyDatabase(null);
    $this->get('http://portaal.test/')->assertOk();
    $this->get('http://portaal.test/activeren')->assertRedirect('http://portaal.test');
});

it('stays closed and says so when the key database does not answer', function () {
    fakeKeyDatabase(null);

    $this->post('http://portaal.test/activeren', ['key' => 'VUNEX-GOED'])
        ->assertSessionHasErrors(['key' => 'We kunnen je key nu niet controleren. Probeer het over een paar minuten opnieuw.']);

    expect(DB::table('portal_activations')->count())->toBe(0);
});
