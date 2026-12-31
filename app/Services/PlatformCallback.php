<?php

namespace App\Services;

use App\Models\Platform;
use Illuminate\Container\Attributes\Singleton;
use Sqids\Sqids;

#[Singleton]
final class PlatformCallback
{
    private readonly Sqids $sqids;

    public function __construct()
    {
        $this->sqids = new Sqids(minLength: 10);
    }

    public function encode(int $id): string
    {
        return $this->sqids->encode([$id]);
    }

    public function resolve(string $key): Platform
    {
        $ids = $this->sqids->decode($key);

        // Sqids can decode several strings to the same ID. Accept only the original encoding.
        abort_unless(count($ids) === 1 && $ids[0] > 0 && $this->encode($ids[0]) === $key, 404);

        return Platform::query()->findOrFail($ids[0]);
    }
}
