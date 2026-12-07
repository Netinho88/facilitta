<?php

namespace App\Services;

use App\Models\FacilitaVida\Hospital;
use App\Models\FacilitaVida\DonationRequest;
use App\Models\User;
use Illuminate\Support\Collection;

class BloodMatchingService
{
    public function __construct(private HospitalService $hospitalService)
    {
    }

    public function matchDonors(int $hospitalId, string $bloodType, string $urgencia = 'normal', bool $automated = false): Collection
    {
        $hospital = Hospital::query()->findOrFail($hospitalId);

        if (!$hospital->isApproved()) {
            abort(403, 'Matching permitido apenas para hospitais aprovados.');
        }

        $dailyLimit = 50;
        $todaySearches = $hospital->activityLogs()
            ->where('acao', 'match_doadores')
            ->whereDate('created_at', now()->toDateString())
            ->count();

        if (!$automated && $todaySearches >= $dailyLimit) {
            abort(429, 'Limite diario de pesquisas de doadores atingido.');
        }

        $candidates = $this->findCandidates((float) $hospital->latitude, (float) $hospital->longitude, $bloodType);

        if (!$automated) {
            $this->hospitalService->logAction(
                $hospital,
                'match_doadores',
                null,
                'Pesquisa de doadores para '.$bloodType.' com urgencia '.$urgencia.'. Resultado: '.$candidates->count()
            );
        }

        return $candidates;
    }

    public function matchDonorsForRequest(DonationRequest $request): Collection
    {
        if ($request->hospital_id) {
            $hospital = $request->hospital;
            abort_unless($hospital && $hospital->isApproved(), 403, 'O hospital precisa estar aprovado para matching.');
            return $this->findCandidates((float) $hospital->latitude, (float) $hospital->longitude, $request->blood_type);
        }

        abort_unless($request->requester_user_id && $request->latitude !== null && $request->longitude !== null, 422, 'O pedido precisa de uma localização para matching.');

        return $this->findCandidates((float) $request->latitude, (float) $request->longitude, $request->blood_type);
    }

    private function findCandidates(float $hospitalLat, float $hospitalLng, string $bloodType): Collection
    {
        $compatibles = $this->compatibleDonorTypes($bloodType);
        return User::query()
            ->where('is_donor', true)
            ->where('disponivel_emergencia', true)
            ->where(function ($query) use ($compatibles) {
                $query->whereIn('blood_type', $compatibles)
                    ->orWhere(function ($legacy) use ($compatibles) {
                        $legacy->where(function ($emptyOfficialType) {
                            $emptyOfficialType->whereNull('blood_type')
                                ->orWhere('blood_type', '');
                        })->whereIn('blood_group', $compatibles);
                    });
            })
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->with('userLevel')
            ->get()
            ->filter(function (User $user) use ($hospitalLat, $hospitalLng) {
                $distance = $this->haversineKm($hospitalLat, $hospitalLng, (float) $user->latitude, (float) $user->longitude);
                $maxRadius = (int) ($user->raio_disponivel_km ?: 20);

                if ($distance > $maxRadius) {
                    return false;
                }

                if ($user->ultima_doacao && $user->ultima_doacao->diffInDays(now()) < 90) {
                    return false;
                }

                return true;
            })
            ->map(function (User $user) use ($hospitalLat, $hospitalLng) {
                $distance = $this->haversineKm($hospitalLat, $hospitalLng, (float) $user->latitude, (float) $user->longitude);
                $user->matching_distance_km = round($distance, 2);
                $user->matching_level_score = $this->levelScore(optional($user->userLevel)->nivel);
                return $user;
            })
            ->sort(function (User $a, User $b) {
                $distanceCompare = $a->matching_distance_km <=> $b->matching_distance_km;
                if ($distanceCompare !== 0) {
                    return $distanceCompare;
                }
                return $b->matching_level_score <=> $a->matching_level_score;
            })
            ->values();
    }

    private function compatibleDonorTypes(string $requestedBloodType): array
    {
        $map = [
            'O-' => ['O-'],
            'O+' => ['O-', 'O+'],
            'A-' => ['O-', 'A-'],
            'A+' => ['O-', 'O+', 'A-', 'A+'],
            'B-' => ['O-', 'B-'],
            'B+' => ['O-', 'O+', 'B-', 'B+'],
            'AB-' => ['O-', 'A-', 'B-', 'AB-'],
            'AB+' => ['O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+'],
        ];

        return $map[$requestedBloodType] ?? [$requestedBloodType];
    }

    private function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return $earthRadius * $c;
    }

    private function levelScore(?string $nivel): int
    {
        return match ($nivel) {
            'diamante' => 4,
            'ouro' => 3,
            'prata' => 2,
            default => 1,
        };
    }
}
