<?php

namespace App\Services;

use App\Models\FacilitaVida\SolidarityPoint;
use App\Models\FacilitaVida\UserLevel;
use App\Models\User;

class SolidarityPointService
{
    public function addPoints(User $user, int $pontos, string $motivo, ?int $referenciaId = null): SolidarityPoint
    {
        $point = SolidarityPoint::create([
            'user_id' => $user->id,
            'pontos' => $pontos,
            'motivo' => $motivo,
            'referencia_id' => $referenciaId,
        ]);

        $this->updateUserLevel($user);

        return $point;
    }

    public function updateUserLevel(User $user): UserLevel
    {
        $total = (int) SolidarityPoint::query()
            ->where('user_id', $user->id)
            ->sum('pontos');

        $nivel = 'bronze';
        if ($total >= 1000) {
            $nivel = 'diamante';
        } elseif ($total >= 500) {
            $nivel = 'ouro';
        } elseif ($total >= 200) {
            $nivel = 'prata';
        }

        return UserLevel::query()->updateOrCreate(
            ['user_id' => $user->id],
            ['total_pontos' => $total, 'nivel' => $nivel]
        );
    }
}
