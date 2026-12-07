<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FacilitaVida\Hospital;
use App\Models\SystemAuditLog;
use App\Services\HospitalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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

    public function license(Request $request, Hospital $hospital)
    {
        $relativePath = (string) $hospital->licenca_path;
        abort_unless(preg_match('/\A[A-Za-z0-9_-]+\.(pdf|jpe?g|png)\z/i', $relativePath) === 1, 404);

        $disk = Storage::disk('hospital_licenses');
        $root = realpath($disk->path(''));
        $absolutePath = realpath($disk->path($relativePath));

        abort_unless(
            $root !== false
                && $absolutePath !== false
                && is_file($absolutePath)
                && str_starts_with($absolutePath, rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR),
            404
        );

        $extension = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));
        $allowedMimeTypes = [
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
        ];
        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($absolutePath);

        abort_unless(isset($allowedMimeTypes[$extension]) && $mimeType === $allowedMimeTypes[$extension], 404);

        SystemAuditLog::query()->create([
            'admin_id' => $request->user()->id,
            'affected_user_id' => $hospital->user_id,
            'amount' => null,
            'ip' => $request->ip(),
            'status' => 'requested',
            'action' => 'hospital_license_download',
            'reason' => 'hospital_id='.$hospital->id,
        ]);

        return $disk->download($relativePath, 'hospital-license.'.$extension, [
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Type' => $mimeType,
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
