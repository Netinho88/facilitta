<?php

namespace App\Services;

use App\Models\CompanyCategory;
use App\Models\Pharmacy;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PharmacyRegistrationService
{
    public function register(User $user, array $data, UploadedFile $license): Pharmacy
    {
        abort_unless(!$user->company()->exists(), 409, 'Esta conta já tem um perfil empresarial associado.');

        $path = $license->store('pharmacy-licenses/'.$user->id, 'local');

        try {
            return DB::transaction(function () use ($user, $data, $path) {
                $category = CompanyCategory::firstOrCreate(
                    ['name' => 'Farmacia'],
                    ['type' => 'empresa']
                );

                $company = $user->company()->create([
                    'company_name' => $data['company_name'],
                    'nif' => $data['nif'],
                    'company_category_id' => $category->id,
                    'description' => $data['description'] ?? null,
                    'business_phone' => $data['business_phone'],
                    'business_email' => $data['business_email'],
                    'address' => $data['address'],
                    'province' => $data['province'],
                    'municipality' => $data['municipality'],
                    'latitude' => !empty($data['pharmacy_location_authorized']) ? ($data['location_latitude'] ?? null) : null,
                    'longitude' => !empty($data['pharmacy_location_authorized']) ? ($data['location_longitude'] ?? null) : null,
                    'opening_time' => $data['opening_time'] ?? null,
                    'closing_time' => $data['closing_time'] ?? null,
                    'status' => 'pending',
                    'plan' => 'free',
                ]);

                return $company->pharmacy()->create([
                    'legal_name' => $data['legal_name'] ?? null,
                    'neighborhood' => $data['bairro'] ?? null,
                    'responsible_name' => $data['responsible_name'],
                    'responsible_role' => $data['responsible_role'] ?? null,
                    'responsible_phone' => $data['responsible_phone'],
                    'license_number' => $data['license_number'],
                    'license_document_path' => $path,
                    'status' => Pharmacy::STATUS_PENDING,
                ]);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
    }
}
