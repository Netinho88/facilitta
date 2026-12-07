<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\FacilitaVida\Hospital;
use App\Models\User;
use App\Services\DashboardRedirectService;
use App\Services\PharmacyRegistrationService;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Throwable;

class RegisteredUserController extends Controller
{
    public function __construct(private DashboardRedirectService $dashboardRedirectService)
    {
    }

    /**
     * Display the registration view.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request)
    {
        $request->merge([
            'type' => $request->input('type', 'user'),
            'account_type' => $request->input('account_type', 'user'),
            'phone_country_code' => $request->input('phone_country_code', '+244'),
            'phone_number' => $request->input('phone_number', '000000000'),
        ]);

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'type' => ['nullable', 'in:user,company,needy,hospital'],
            'account_type' => ['nullable', 'in:user,company,hospital'],
            'blood_group' => ['required_if:type,needy', 'nullable', 'string', 'max:10'],
            'company_name' => ['required_if:type,company', 'nullable', 'string', 'max:255'],
            'nif' => ['required_if:type,company', 'nullable', 'regex:/^[0-9]+$/', 'max:30', Rule::unique('companies', 'nif'), Rule::unique('users', 'nif')],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'business_phone' => ['required_if:type,company', 'nullable', 'string', 'max:30'],
            'business_email' => ['required_if:type,company', 'nullable', 'email', 'max:255'],
            'address' => ['required_if:type,company', 'nullable', 'string', 'max:255'],
            'province' => ['required_if:type,company', 'nullable', 'string', 'max:120'],
            'municipality' => ['required_if:type,company', 'nullable', 'string', 'max:120'],
            'bairro' => ['nullable', 'string', 'max:120'],
            'responsible_name' => ['required_if:type,company', 'nullable', 'string', 'max:255'],
            'responsible_role' => ['nullable', 'string', 'max:120'],
            'responsible_phone' => ['required_if:type,company', 'nullable', 'string', 'max:30'],
            'license_number' => ['required_if:type,company', 'nullable', 'string', 'max:100'],
            'pharmacy_license' => ['required_if:type,company', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'opening_time' => ['nullable', 'date_format:H:i'],
            'closing_time' => ['nullable', 'date_format:H:i'],
            'pharmacy_location_authorized' => ['nullable', 'boolean'],
            'description' => ['required_if:type,needy', 'nullable', 'string', 'max:2000'],
            'phone_country_code' => ['nullable', 'regex:/^\+[0-9]+$/', 'max:6'],
            'phone_number' => ['nullable', 'regex:/^[0-9]+$/', 'max:30'],
            'location_latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_if:pharmacy_location_authorized,1', 'required_if:type,needy'],
            'location_longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_if:pharmacy_location_authorized,1', 'required_if:type,needy'],
            'location_accuracy' => ['nullable', 'numeric', 'min:0'],
            'hospital_nome_oficial' => ['required_if:type,hospital', 'nullable', 'string', 'max:255'],
            'hospital_tipo' => ['required_if:type,hospital', 'nullable', 'in:publico,privado,clinica,banco_sangue'],
            'hospital_nif' => ['required_if:type,hospital', 'nullable', 'regex:/^[0-9]+$/', 'max:30', Rule::unique('hospitals', 'nif')],
            'hospital_licenca' => ['required_if:type,hospital', 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'hospital_email_institucional' => ['required_if:type,hospital', 'nullable', 'email', 'max:255'],
            'hospital_telefone_institucional' => ['required_if:type,hospital', 'nullable', 'string', 'max:30'],
            'hospital_provincia' => ['required_if:type,hospital', 'nullable', 'string', 'max:120'],
            'hospital_municipio' => ['required_if:type,hospital', 'nullable', 'string', 'max:120'],
            'hospital_bairro' => ['nullable', 'string', 'max:120'],
            'hospital_endereco' => ['required_if:type,hospital', 'nullable', 'string', 'max:255'],
            'hospital_latitude' => ['required_if:type,hospital', 'nullable', 'numeric', 'between:-90,90'],
            'hospital_longitude' => ['required_if:type,hospital', 'nullable', 'numeric', 'between:-180,180'],
        ]);

        if ($request->type !== 'company') {
            $request->merge(['nif' => null, 'company_name' => null]);
        }

        // Keep account_type aligned with the selected registration flow; never
        // grant company-area access through a mismatched hidden form value.
        $accountType = $request->type === 'company'
            ? 'company'
            : ($request->type === 'hospital' ? 'hospital' : 'user');

        $userAttributes = [
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'type' => $request->type,
            'account_type' => $accountType,
            'blood_group' => $request->blood_group,
            'blood_type' => $request->blood_group,
            'blood_visibility' => true,
            'company_name' => $request->company_name,
            'nif' => $request->nif,
            'category' => $request->type === 'company' ? 'Farmacia' : null,
            'description' => $request->description,
            'phone_country_code' => $request->phone_country_code,
            'phone_number' => $request->phone_number,
            // Business coordinates belong to Company, not to the owner's personal profile.
            'latitude' => $request->type === 'company' ? null : $request->location_latitude,
            'longitude' => $request->type === 'company' ? null : $request->location_longitude,
            'location_accuracy' => $request->type === 'company' ? null : $request->location_accuracy,
            'location_updated_at' => ($request->type !== 'company' && $request->filled('location_latitude') && $request->filled('location_longitude')) ? now() : null,
        ];

        if ($request->type === 'company') {
            $pharmacy = null;
            try {
                $user = DB::transaction(function () use ($userAttributes, $request, &$pharmacy) {
                    $registeredUser = User::create($userAttributes);
                    $pharmacy = app(PharmacyRegistrationService::class)->register($registeredUser, $request->all(), $request->file('pharmacy_license'));

                    return $registeredUser;
                }, 3);
            } catch (Throwable $exception) {
                if ($pharmacy && $pharmacy->license_document_path) {
                    Storage::disk('local')->delete($pharmacy->license_document_path);
                }

                throw $exception;
            }
        } else {
            $user = User::create($userAttributes);
        }

        if ($user->isHospital()) {
            $licensePath = $request->file('hospital_licenca')->store('hospital-licenses', 'public');

            Hospital::create([
                'user_id' => $user->id,
                'nome_oficial' => $request->hospital_nome_oficial,
                'tipo' => $request->hospital_tipo,
                'nif' => $request->hospital_nif,
                'licenca_path' => $licensePath,
                'email_institucional' => $request->hospital_email_institucional,
                'telefone_institucional' => $request->hospital_telefone_institucional,
                'provincia' => $request->hospital_provincia,
                'municipio' => $request->hospital_municipio,
                'bairro' => $request->hospital_bairro,
                'endereco' => $request->hospital_endereco,
                'latitude' => $request->hospital_latitude,
                'longitude' => $request->hospital_longitude,
                'status' => 'pendente',
            ]);
        }

        Auth::login($user);

        $redirect = $user->type === 'company'
            ? redirect()->route('pharmacy.dashboard')
            : redirect()->route($this->dashboardRedirectService->getRouteName($user));
        if ($user->type === 'company') {
            $redirect->with('status', 'Cadastro de farmácia enviado. O estabelecimento ficará pendente até à verificação administrativa.');
        }
        if ($user->isHospital()) {
            $redirect->with('status', 'Seu cadastro esta em analise pela equipe.');
        }

        return $redirect;
    }
}
