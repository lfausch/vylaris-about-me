<?php

namespace App\Support;

use App\Models\Organization;

/** The organisation the current request (or job) acts for. */
final class Tenant
{
    private static ?Organization $current = null;

    public static function set(?Organization $organization): void
    {
        self::$current = $organization;
    }

    public static function get(): ?Organization
    {
        return self::$current;
    }

    public static function id(): ?int
    {
        return self::$current?->id;
    }

    public static function run(Organization $organization, callable $callback): mixed
    {
        $previous = self::$current;
        self::$current = $organization;
        try {
            return $callback();
        } finally {
            self::$current = $previous;
        }
    }
}
