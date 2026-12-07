<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FacilitaVida\Hospital;
use App\Services\HospitalService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HospitalAdminController extends Controller
{
    public function __construct(private HospitalService $hospitalService)
    {
    }

    public function index(Request $request): View
    {
        return view('admin.hospitals', [
            'hospitals' => Hospital::query()
                ->with('user:id,name,email')
                ->latest()
                ->paginate(20),
        ]);
    }

    public function approve(Request $request, Hospital $hospital)
    {
        $this->hospitalService->approveHospital($hospital, $request->user()->id);

        return redirect()->route('admin.hospitals')->with('status', 'Hospital aprovado com sucesso.');
    }

    public function reject(Request $request, Hospital $hospital)
    {
        $this->hospitalService->rejectHospital($hospital, $request->user()->id);

        return redirect()->route('admin.hospitals')->with('status', 'Hospital rejeitado.');
    }
}
