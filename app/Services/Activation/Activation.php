<?php

namespace App\Services\Activation;

use App\Support\Portal;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * A self-hosted portal needs a valid key. The key is kept in storage/app/private, which
 * survives restarts and updates, and is checked again after a restart and once a day.
 */
class Activation
{
    public const CACHE_KEY = 'activation';

    private const FILE = 'activation.key';

    public function __construct(private KeyDatabase $keys) {}

    public function required(): bool
    {
        if (! Portal::single() || ! $this->keys->configured()) {
            return false;
        }

        $key = Storage::disk('local')->get(self::FILE);

        if (blank($key)) {
            return true;
        }

        $hash = $this->hash($key);

        if (Cache::get(self::CACHE_KEY) === $hash) {
            return false;
        }

        try {
            if (! $this->keys->has($hash)) {
                return true;
            }
            Cache::put(self::CACHE_KEY, $hash, now()->addDay());
        } catch (RuntimeException $exception) {
            // An activated portal stays open while the key database is down.
            Log::warning($exception->getMessage());
            Cache::put(self::CACHE_KEY, $hash, now()->addMinutes(10));
        }

        return false;
    }

    public function activate(string $key): bool
    {
        $hash = $this->hash($key);

        if (! $this->keys->has($hash)) {
            return false;
        }

        if (! Storage::disk('local')->put(self::FILE, $this->normalize($key))) {
            throw new RuntimeException('The activation key could not be written to storage/app/private.');
        }
        Cache::put(self::CACHE_KEY, $hash, now()->addDay());

        return true;
    }

    private function hash(string $key): string
    {
        return hash('sha256', $this->normalize($key));
    }

    private function normalize(string $key): string
    {
        return mb_strtoupper(trim($key));
    }
}
