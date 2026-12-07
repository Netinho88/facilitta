<?php

namespace App\Services;

class BloodStockService
{
    public function resolveStatus(int $quantidade, ?string $manualStatus = null): string
    {
        if ($manualStatus && in_array($manualStatus, ['normal', 'baixo', 'critico'], true)) {
            return $manualStatus;
        }

        if ($quantidade <= 0) {
            return 'critico';
        }

        $lowLimit = (int) config('facilita_vida.blood_stock_low_limit', 5);
        if ($quantidade < $lowLimit) {
            return 'baixo';
        }

        return 'normal';
    }
}
