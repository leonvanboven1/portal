<?php

namespace App\Services\Activation;

use App\Support\Portal;
use Illuminate\Support\Facades\DB;

/** A new self-hosted portal asks for a key once; after that it never contacts the key database again. */
class Activation
{
    public function __construct(private KeyDatabase $keys) {}

    public function required(): bool
    {
        return Portal::single()
            && ! Portal::demo()
            && $this->keys->configured()
            && ! DB::table('portal_activations')->exists();
    }

    public function activate(string $key): bool
    {
        $hash = hash('sha256', mb_strtoupper(trim($key)));

        if (! $this->keys->has($hash)) {
            return false;
        }

        DB::table('portal_activations')->insert(['key_hash' => $hash, 'activated_at' => now()]);

        return true;
    }
}
