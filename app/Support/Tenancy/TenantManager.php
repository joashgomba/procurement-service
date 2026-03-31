<?php

namespace App\Support\Tenancy;

final class TenantManager
{
    private static ?int $companyId = null;
    private static ?int $userId = null;

    public static function set(int $companyId, int $userId): void
    {
        self::$companyId = $companyId;
        self::$userId = $userId;
    }

    public static function companyId(): ?int
    {
        return self::$companyId;
    }

    public static function userId(): ?int
    {
        return self::$userId;
    }

    public static function clear(): void
    {
        self::$companyId = null;
        self::$userId = null;
    }
}
