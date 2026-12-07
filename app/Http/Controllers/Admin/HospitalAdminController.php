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
        $admin = $request->user();
        abort_unless($admin && $admin->is_admin && in_array($admin->admin_level, ['super', 'full'], true), 403);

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

        $file = @fopen($absolutePath, 'rb');
        abort_unless(is_resource($file), 404);

        $maxBytes = 5 * 1024 * 1024;

        try {
            $openedStat = fstat($file);
            $resolvedAfterOpen = realpath($disk->path($relativePath));
            $pathStat = $resolvedAfterOpen === false ? false : stat($resolvedAfterOpen);
            $sameResolvedPath = $resolvedAfterOpen !== false
                && (DIRECTORY_SEPARATOR === '\\'
                    ? strcasecmp($resolvedAfterOpen, $absolutePath) === 0
                    : $resolvedAfterOpen === $absolutePath);

            abort_unless(
                $sameResolvedPath
                    && is_array($openedStat)
                    && is_array($pathStat)
                    && isset($openedStat['dev'], $openedStat['ino'], $openedStat['size'], $openedStat['mode'])
                    && isset($pathStat['dev'], $pathStat['ino'])
                    && $openedStat['dev'] === $pathStat['dev']
                    && $openedStat['ino'] === $pathStat['ino']
                    && (($openedStat['mode'] & 0170000) === 0100000)
                    && $openedStat['size'] <= $maxBytes,
                404
            );

            $contents = stream_get_contents($file, $maxBytes + 1);
            abort_unless(
                is_string($contents)
                    && strlen($contents) === $openedStat['size']
                    && strlen($contents) <= $maxBytes,
                404
            );

            $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents);
            abort_unless(isset($allowedMimeTypes[$extension]) && $mimeType === $allowedMimeTypes[$extension], 404);
        } finally {
            if (is_resource($file)) {
                fclose($file);
            }
        }

        SystemAuditLog::query()->create([
            'admin_id' => $request->user()->id,
            'affected_user_id' => $hospital->user_id,
            'amount' => null,
            'ip' => $request->ip(),
            'status' => 'requested',
            'action' => 'hospital_license_download',
            'reason' => 'hospital_id='.$hospital->id,
        ]);

        return response()->streamDownload(static function () use ($contents): void {
            echo $contents;
        }, 'hospital-license.'.$extension, [
            'Cache-Control' => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Type' => $mimeType,
            'Content-Length' => (string) strlen($contents),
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
