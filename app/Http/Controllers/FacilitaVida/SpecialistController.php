<?php

namespace App\Http\Controllers\FacilitaVida;

use App\Http\Controllers\Controller;
use App\Models\FacilitaVida\Specialist;
use App\Services\HospitalService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SpecialistController extends Controller
{
    public function __construct(private HospitalService $hospitalService)
    {
    }

    public function index(Request $request): View
    {
        $hospital = $request->user()->hospital()->firstOrFail();

        return view('hospital.specialists', [
            'hospital' => $hospital,
            'specialists' => $hospital->specialists()->latest()->paginate(20),
        ]);
    }

    public function store(Request $request)
    {
        $hospital = $request->user()->hospital()->firstOrFail();

        $validated = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'especialidade' => ['required', 'string', 'max:255'],
            'numero_ordem_profissional' => ['nullable', 'string', 'max:120'],
            'foto' => ['nullable', 'image', 'max:4096'],
            'biografia' => ['nullable', 'string', 'max:3000'],
            'dias_disponiveis' => ['nullable', 'array'],
            'dias_disponiveis.*' => ['string', 'max:20'],
            'horario_inicio' => ['nullable', 'date_format:H:i'],
            'horario_fim' => ['nullable', 'date_format:H:i'],
            'ativo' => ['nullable', 'boolean'],
        ]);

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')->store('hospital/specialists', 'public');
        }
        $validated['hospital_id'] = $hospital->id;
        $validated['ativo'] = $request->boolean('ativo', true);

        Specialist::create($validated);

        $this->hospitalService->logAction($hospital, 'criar_especialista', null, 'Especialista criado.');

        return redirect()->route('hospital.specialists.index')->with('status', 'Especialista criado com sucesso.');
    }

    public function update(Request $request, Specialist $specialist)
    {
        $hospital = $request->user()->hospital()->firstOrFail();
        abort_unless($specialist->hospital_id === $hospital->id, 403);

        $validated = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'especialidade' => ['required', 'string', 'max:255'],
            'numero_ordem_profissional' => ['nullable', 'string', 'max:120'],
            'foto' => ['nullable', 'image', 'max:4096'],
            'biografia' => ['nullable', 'string', 'max:3000'],
            'dias_disponiveis' => ['nullable', 'array'],
            'dias_disponiveis.*' => ['string', 'max:20'],
            'horario_inicio' => ['nullable', 'date_format:H:i'],
            'horario_fim' => ['nullable', 'date_format:H:i'],
            'ativo' => ['nullable', 'boolean'],
        ]);

        if ($request->hasFile('foto')) {
            $validated['foto'] = $request->file('foto')->store('hospital/specialists', 'public');
        }
        $validated['ativo'] = $request->boolean('ativo', $specialist->ativo);

        $specialist->update($validated);

        $this->hospitalService->logAction($hospital, 'editar_especialista', null, 'Especialista atualizado.');

        return redirect()->route('hospital.specialists.index')->with('status', 'Especialista atualizado com sucesso.');
    }

    public function toggle(Request $request, Specialist $specialist)
    {
        $hospital = $request->user()->hospital()->firstOrFail();
        abort_unless($specialist->hospital_id === $hospital->id, 403);

        $specialist->update(['ativo' => !$specialist->ativo]);

        $this->hospitalService->logAction($hospital, 'alternar_especialista', null, 'Status de especialista alterado.');

        return redirect()->route('hospital.specialists.index')->with('status', 'Status alterado com sucesso.');
    }

    public function destroy(Request $request, Specialist $specialist)
    {
        $hospital = $request->user()->hospital()->firstOrFail();
        abort_unless($specialist->hospital_id === $hospital->id, 403);

        $specialist->delete();

        $this->hospitalService->logAction($hospital, 'remover_especialista', null, 'Especialista removido.');

        return redirect()->route('hospital.specialists.index')->with('status', 'Especialista removido com sucesso.');
    }
}
