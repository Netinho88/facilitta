<?php

namespace App\Http\Controllers\FacilitaVida;

use App\Http\Controllers\Controller;
use App\Models\FacilitaVida\Appointment;
use App\Models\FacilitaVida\Hospital;
use App\Models\FacilitaVida\Specialist;
use App\Services\HospitalService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function __construct(private HospitalService $hospitalService)
    {
    }

    public function index(Request $request): View
    {
        $hospital = $request->user()->hospital()->firstOrFail();

        return view('hospital.appointments', [
            'hospital' => $hospital,
            'appointments' => $hospital->appointments()
                ->with(['user:id,name,email', 'specialist:id,nome,especialidade'])
                ->latest()
                ->paginate(20),
        ]);
    }

    public function updateStatus(Request $request, Appointment $appointment)
    {
        $hospital = $request->user()->hospital()->firstOrFail();
        abort_unless($appointment->hospital_id === $hospital->id, 403);

        $validated = $request->validate([
            'status' => ['required', 'in:confirmado,cancelado,concluido'],
        ]);

        $appointment->update(['status' => $validated['status']]);

        if ($validated['status'] === 'confirmado') {
            $this->hospitalService->logAction(
                $hospital,
                'confirmar_consulta',
                $appointment->user_id,
                'Consulta presencial confirmada.'
            );
        }

        return redirect()->route('hospital.appointments.index')->with('status', 'Status da consulta atualizado.');
    }

    public function create(Hospital $hospital): View
    {
        $specialists = Specialist::query()
            ->where('hospital_id', $hospital->id)
            ->where('ativo', true)
            ->orderBy('nome')
            ->get();

        return view('hospital.appointment-create', [
            'hospital' => $hospital,
            'specialists' => $specialists,
        ]);
    }

    public function store(Request $request, Hospital $hospital)
    {
        $validated = $request->validate([
            'specialist_id' => ['nullable', 'exists:specialists,id'],
            'data' => ['required', 'date'],
            'hora' => ['required', 'date_format:H:i'],
            'motivo' => ['nullable', 'string', 'max:2000'],
        ]);

        if (!empty($validated['specialist_id'])) {
            $specialist = Specialist::query()->findOrFail($validated['specialist_id']);
            abort_unless($specialist->hospital_id === $hospital->id, 422, 'Especialista invalido para este hospital.');
        }

        Appointment::create([
            'user_id' => $request->user()->id,
            'hospital_id' => $hospital->id,
            'specialist_id' => $validated['specialist_id'] ?? null,
            'data' => $validated['data'],
            'hora' => $validated['hora'],
            'motivo' => $validated['motivo'] ?? null,
            'status' => 'pendente',
        ]);

        return redirect()->route('hospital.public', $hospital->id)->with('status', 'Solicitacao de agendamento enviada.');
    }
}
