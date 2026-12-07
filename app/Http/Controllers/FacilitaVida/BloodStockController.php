<?php

namespace App\Http\Controllers\FacilitaVida;

use App\Http\Controllers\Controller;
use App\Models\FacilitaVida\BloodStock;
use App\Services\BloodStockService;
use App\Services\HospitalService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BloodStockController extends Controller
{
    public function __construct(
        private BloodStockService $bloodStockService,
        private HospitalService $hospitalService
    ) {
    }

    public function index(Request $request): View
    {
        $hospital = $request->user()->hospital()->firstOrFail();
        $types = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

        $stocks = BloodStock::query()
            ->where('hospital_id', $hospital->id)
            ->get()
            ->keyBy('blood_type');

        return view('hospital.blood-stocks', [
            'hospital' => $hospital,
            'types' => $types,
            'stocks' => $stocks,
        ]);
    }

    public function upsert(Request $request)
    {
        $hospital = $request->user()->hospital()->firstOrFail();

        $validated = $request->validate([
            'blood_type' => ['required', 'in:A+,A-,B+,B-,AB+,AB-,O+,O-'],
            'quantidade' => ['required', 'integer', 'min:0'],
            'status_manual' => ['nullable', 'in:normal,baixo,critico'],
        ]);

        $status = $this->bloodStockService->resolveStatus((int) $validated['quantidade'], $validated['status_manual'] ?? null);

        BloodStock::query()->updateOrCreate(
            [
                'hospital_id' => $hospital->id,
                'blood_type' => $validated['blood_type'],
            ],
            [
                'quantidade' => $validated['quantidade'],
                'status' => $status,
            ]
        );

        $this->hospitalService->logAction(
            $hospital,
            'atualizar_estoque',
            null,
            'Estoque atualizado para '.$validated['blood_type'].' (status: '.$status.').'
        );

        return redirect()->route('hospital.blood-stocks.index')->with('status', 'Estoque atualizado com sucesso.');
    }
}
