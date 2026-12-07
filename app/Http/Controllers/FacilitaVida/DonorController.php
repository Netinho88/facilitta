<?php

namespace App\Http\Controllers\FacilitaVida;

use App\Http\Controllers\Controller;
use App\Models\FacilitaVida\UserLevel;
use App\Models\User;
use App\Services\SolidarityPointService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DonorController extends Controller
{
    public function __construct(private SolidarityPointService $pointService)
    {
    }

    public function become(): View
    {
        return view('facilita-vida.become-donor', [
            'user' => auth()->user(),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'blood_type' => ['nullable', 'in:A+,A-,B+,B-,AB+,AB-,O+,O-'],
            'ultima_doacao' => ['nullable', 'date'],
            'is_donor' => ['nullable', 'boolean'],
            'disponivel_emergencia' => ['nullable', 'boolean'],
            'raio_disponivel_km' => ['required', 'integer', 'min:1', 'max:500'],
            'blood_visibility' => ['nullable', 'boolean'],
            'provincia' => ['nullable', 'string', 'max:120'],
        ]);

        $wasDonor = (bool) $user->is_donor;
        $wasVisible = (bool) $user->blood_visibility;
        $isDonor = $request->boolean('is_donor', false);
        $emergencyAvailable = $isDonor && $request->boolean('disponivel_emergencia', false);

        $bloodType = $validated['blood_type'] ?? $user->blood_type ?: $user->blood_group;
        if ($isDonor && empty($bloodType)) {
            throw ValidationException::withMessages([
                'blood_type' => 'Selecione o grupo sanguineo para ativar o perfil de doador.',
            ]);
        }

        $user->update([
            'blood_type' => $bloodType,
            'blood_group' => $bloodType,
            'ultima_doacao' => $validated['ultima_doacao'] ?? null,
            'is_donor' => $isDonor,
            'disponivel_emergencia' => $emergencyAvailable,
            'raio_disponivel_km' => $validated['raio_disponivel_km'],
            // An unchecked checkbox is omitted from the request; treat omission as false.
            'blood_visibility' => $request->boolean('blood_visibility'),
            'provincia' => $validated['provincia'] ?? $user->provincia,
        ]);

        if (!$wasDonor && $user->is_donor) {
            $this->pointService->addPoints($user, 10, 'perfil_doador_completo');
        }

        if (!$wasVisible && $user->blood_visibility) {
            $this->pointService->addPoints($user, 20, 'grupo_visivel');
        }

        return redirect()->route('facilita-vida.become-donor')->with('status', 'Perfil de doador atualizado com sucesso.');
    }

    public function ranking(Request $request, ?string $provincia = null): View
    {
        $provincia = $provincia ?: $request->query('provincia');

        $query = UserLevel::query()
            ->join('users', 'users.id', '=', 'user_levels.user_id')
            ->select([
                'user_levels.user_id',
                'user_levels.total_pontos',
                'user_levels.nivel',
                'users.name',
                'users.provincia',
                'users.blood_type',
            ])
            ->where('users.is_donor', true);

        if ($provincia) {
            $query->where('users.provincia', $provincia);
        }

        $donors = $query
            ->orderByDesc('user_levels.total_pontos')
            ->limit(10)
            ->get();

        return view('facilita-vida.ranking', [
            'donors' => $donors,
            'provincia' => $provincia,
            'provincias' => User::query()
                ->whereNotNull('provincia')
                ->where('provincia', '!=', '')
                ->distinct()
                ->orderBy('provincia')
                ->pluck('provincia'),
        ]);
    }
}
