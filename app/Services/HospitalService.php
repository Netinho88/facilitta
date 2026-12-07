<?php

namespace App\Services;

use App\Models\FacilitaVida\Hospital;
use App\Models\FacilitaVida\HospitalActivityLog;

class HospitalService
{
    public function logAction(Hospital $hospital, string $acao, ?int $userIdRelacionado = null, ?string $descricao = null): HospitalActivityLog
    {
        return HospitalActivityLog::create([
            'hospital_id' => $hospital->id,
            'acao' => $acao,
            'user_id_relacionado' => $userIdRelacionado,
            'descricao' => $descricao,
        ]);
    }

    public function approveHospital(Hospital $hospital, int $adminId): void
    {
        $hospital->update([
            'status' => 'aprovado',
            'verificado_em' => now(),
            'aprovado_por' => $adminId,
        ]);
    }

    public function rejectHospital(Hospital $hospital, int $adminId): void
    {
        $hospital->update([
            'status' => 'rejeitado',
            'verificado_em' => now(),
            'aprovado_por' => $adminId,
        ]);
    }
}
