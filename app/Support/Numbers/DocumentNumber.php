<?php

namespace App\Support\Numbers;

use App\Support\Tenancy\TenantManager;

final class DocumentNumber
{
    public static function make(string $prefix): string
    {
        $year = date('Y');
        $company = TenantManager::companyId() ?? 0;
        $rand = strtoupper(substr(hash('sha1', $prefix.'|'.$year.'|'.$company.'|'.microtime(true)), 0, 3));
        $seq = random_int(1, 999);

        return sprintf('%s-%s-%03d%s', $prefix, $year, $seq, $rand);
    }
}
