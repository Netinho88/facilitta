<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pharmacy;
use App\Models\PharmacyVerificationEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PharmacyAdminController extends Controller
{
    public function index(Request $request)
    {
        $this->ensureAdministrator($request->user());
        $status = $request->query('status');
        $pharmacies = Pharmacy::query()
            ->whereNotNull('company_id')
            ->with(['company.owner', 'verifier', 'verificationEvents.admin'])
            ->when(in_array($status, ['pending', 'approved', 'rejected', 'suspended'], true), fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.pharmacies', compact('pharmacies', 'status'));
    }

    public function document(Pharmacy $pharmacy)
    {
        $this->ensureAdministrator(request()->user());
        abort_unless($pharmacy->company_id, 404);
        abort_unless($pharmacy->license_document_path, 404);
        abort_unless(Storage::disk('local')->exists($pharmacy->license_document_path), 404);

        return Storage::disk('local')->download($pharmacy->license_document_path);
    }

    public function decide(Request $request, Pharmacy $pharmacy)
    {
        $this->ensureAdministrator($request->user());
        abort_unless($pharmacy->company_id, 404);
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected,suspended'],
            'reason' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $pharmacy, $data) {
            $locked = Pharmacy::query()->lockForUpdate()->findOrFail($pharmacy->id);
            $locked->update([
                'status' => $data['decision'],
                'verification_reason' => $data['reason'],
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
            ]);

            PharmacyVerificationEvent::query()->create([
                'pharmacy_id' => $locked->id,
                'admin_user_id' => $request->user()->id,
                'decision' => $data['decision'],
                'reason' => $data['reason'],
            ]);
        }, 3);

        return redirect()->route('admin.pharmacies')->with('status', 'Decisao de verificacao registada.');
    }

    private function ensureAdministrator($user): void
    {
        abort_unless($user && $user->is_admin, 403);
    }
}
