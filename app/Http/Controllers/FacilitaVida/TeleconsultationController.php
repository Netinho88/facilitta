<?php

namespace App\Http\Controllers\FacilitaVida;

use App\Http\Controllers\Controller;
use App\Models\FacilitaVida\Teleconsultation;
use App\Services\HospitalService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeleconsultationController extends Controller
{
    public function __construct(private HospitalService $hospitalService)
    {
    }

    public function index(Request $request): View
    {
        $hospital = $request->user()->hospital()->firstOrFail();

        return view('hospital.teleconsultations', [
            'hospital' => $hospital,
            'teleconsultations' => $hospital->teleconsultations()
                ->with(['user:id,name,email', 'specialist:id,nome,especialidade'])
                ->latest()
                ->paginate(20),
        ]);
    }

    public function store(Request $request)
    {
        $hospital = $request->user()->hospital()->firstOrFail();

        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'specialist_id' => ['nullable', 'exists:specialists,id'],
            'data' => ['required', 'date'],
            'hora' => ['required', 'date_format:H:i'],
            'link_sessao' => ['nullable', 'url', 'max:2000'],
            'status' => ['nullable', 'in:pendente,confirmado,concluido,cancelado'],
        ]);

        $teleconsultation = Teleconsultation::create([
            'user_id' => $validated['user_id'],
            'hospital_id' => $hospital->id,
            'specialist_id' => $validated['specialist_id'] ?? null,
            'data' => $validated['data'],
            'hora' => $validated['hora'],
            'link_sessao' => $validated['link_sessao'] ?? null,
            'status' => $validated['status'] ?? 'pendente',
        ]);

        $this->hospitalService->logAction(
            $hospital,
            'criar_teleconsulta',
            $teleconsultation->user_id,
            'Teleconsulta criada/atualizada com link manual.'
        );

        return redirect()->route('hospital.teleconsultations.index')->with('status', 'Teleconsulta registrada com sucesso.');
    }

    public function updateStatus(Request $request, Teleconsultation $teleconsultation)
    {
        $hospital = $request->user()->hospital()->firstOrFail();
        abort_unless($teleconsultation->hospital_id === $hospital->id, 403);

        $validated = $request->validate([
            'status' => ['required', 'in:pendente,confirmado,concluido,cancelado'],
            'link_sessao' => ['nullable', 'url', 'max:2000'],
        ]);

        $teleconsultation->update($validated);

        $this->hospitalService->logAction(
            $hospital,
            'atualizar_teleconsulta',
            $teleconsultation->user_id,
            'Status/link de teleconsulta atualizado.'
        );

        return redirect()->route('hospital.teleconsultations.index')->with('status', 'Teleconsulta atualizada.');
    }
}
