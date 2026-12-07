<?php

namespace App\Http\Controllers\FacilitaVida;

use App\Http\Controllers\Controller;
use App\Models\FacilitaVida\Hospital;
use App\Models\FacilitaVida\Specialist;
use App\Models\User;
use App\Services\HospitalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class HospitalDashboardController extends Controller
{
    public function __construct(private HospitalService $hospitalService)
    {
    }

    public function dashboard(Request $request): View
    {
        $hospital = $this->resolveHospitalFromAuth($request);

        return view('hospital.dashboard', [
            'hospital' => $hospital->loadCount([
                'specialists',
                'donationRequests',
                'appointments',
                'teleconsultations',
                'activityLogs',
            ]),
            'activeEmergencies' => $hospital->donationRequests()->where('status', 'ativo')->count(),
            'criticalStocks' => $hospital->bloodStocks()->where('status', 'critico')->count(),
            'upcomingAppointments' => $hospital->appointments()->whereDate('data', '>=', now()->toDateString())->count(),
        ]);
    }

    public function bloodGroups(Request $request): View
    {
        $hospital = $this->resolveHospitalFromAuth($request);
        $group = trim((string) $request->query('blood_group', ''));

        $query = User::query()
            ->where('is_donor', true)
            ->where('disponivel_emergencia', true)
            ->whereNotNull('blood_type')
            ->orderBy('name');

        if ($group !== '') {
            $query->where('blood_type', $group);
        }

        $users = $query->paginate(20)->withQueryString();
        $users->setCollection(
            $users->getCollection()
                ->filter(fn (User $user) => Gate::forUser($request->user())->allows('view-user-blood', $user))
                ->values()
        );

        $bloodRequests = $hospital->donationRequests()
            ->where('status', 'ativo')
            ->when($group !== '', fn ($requests) => $requests->where('blood_type', $group))
            ->latest()
            ->get(['id', 'hospital_id', 'blood_type', 'quantidade', 'urgencia', 'mensagem', 'created_at']);

        $this->hospitalService->logAction(
            $hospital,
            'visualizar_grupo_sanguineo',
            null,
            'Consulta de grupos sanguineos por hospital aprovado.'
        );

        return view('hospital.blood-groups', [
            'hospital' => $hospital,
            'users' => $users,
            'bloodRequests' => $bloodRequests,
            'bloodGroupFilter' => $group,
        ]);
    }

    public function settings(Request $request): View
    {
        return view('hospital.settings', [
            'hospital' => $this->resolveHospitalFromAuth($request),
        ]);
    }

    public function updateSettings(Request $request)
    {
        $hospital = $this->resolveHospitalFromAuth($request);

        $validated = $request->validate([
            'horario_funcionamento' => ['nullable', 'string', 'max:120'],
            'atendimento_24h' => ['nullable', 'boolean'],
            'aceita_seguro' => ['nullable', 'boolean'],
            'descricao_institucional' => ['nullable', 'string', 'max:4000'],
            'foto_capa' => ['nullable', 'image', 'max:5120'],
            'logotipo' => ['nullable', 'image', 'max:5120'],
        ]);

        if ($request->hasFile('foto_capa')) {
            $validated['foto_capa'] = $request->file('foto_capa')->store('hospital/capas', 'public');
        }
        if ($request->hasFile('logotipo')) {
            $validated['logotipo'] = $request->file('logotipo')->store('hospital/logotipos', 'public');
        }

        $validated['atendimento_24h'] = $request->boolean('atendimento_24h');
        $validated['aceita_seguro'] = $request->boolean('aceita_seguro');

        $hospital->update($validated);

        $this->hospitalService->logAction($hospital, 'atualizar_configuracoes', null, 'Configuracoes institucionais atualizadas.');

        return redirect()->route('hospital.settings')->with('status', 'Configuracoes atualizadas com sucesso.');
    }

    public function logs(Request $request): View
    {
        $hospital = $this->resolveHospitalFromAuth($request);

        return view('hospital.logs', [
            'hospital' => $hospital,
            'logs' => $hospital->activityLogs()->with('relatedUser:id,name,email')->latest()->paginate(30),
        ]);
    }

    public function publicIndex(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $province = trim((string) $request->query('provincia', ''));
        $municipality = trim((string) $request->query('municipio', ''));
        $type = trim((string) $request->query('tipo', ''));
        $specialty = trim((string) $request->query('especialidade', ''));
        $hasSearch = $search !== '';
        $hasSelectionFilters = $province !== '' || $municipality !== '' || $type !== '' || $specialty !== '';

        $approvedHospitals = Hospital::query()->where('status', 'aprovado');
        $query = (clone $approvedHospitals)->with([
            'specialists' => function ($specialists) {
                $specialists->where('ativo', true)
                    ->select(['id', 'hospital_id', 'especialidade'])
                    ->orderBy('especialidade');
            },
        ])->withCount(['donationRequests as active_blood_requests_count' => fn ($requests) => $requests->where('status', 'ativo')]);

        if ($search !== '') {
            $query->where(function ($hospitals) use ($search) {
                $hospitals->where('nome_oficial', 'like', '%'.$search.'%')
                    ->orWhereHas('specialists', function ($specialists) use ($search) {
                        $specialists->where('ativo', true)
                            ->where('especialidade', 'like', '%'.$search.'%');
                    });
            });
        }

        if ($province !== '') {
            $query->where('provincia', $province);
        }

        if ($municipality !== '') {
            $query->where('municipio', $municipality);
        }

        if ($type !== '') {
            $query->where('tipo', $type);
        }

        if ($specialty !== '') {
            $query->whereHas('specialists', function ($specialists) use ($specialty) {
                $specialists->where('ativo', true)->where('especialidade', $specialty);
            });
        }

        return view('hospital.index', [
            'hospitals' => $query->orderBy('nome_oficial')->paginate(12)->withQueryString(),
            'provinces' => (clone $approvedHospitals)->whereNotNull('provincia')->where('provincia', '!=', '')
                ->distinct()->orderBy('provincia')->pluck('provincia'),
            'municipalities' => (clone $approvedHospitals)->whereNotNull('municipio')->where('municipio', '!=', '')
                ->distinct()->orderBy('municipio')->pluck('municipio'),
            'types' => (clone $approvedHospitals)->whereNotNull('tipo')->distinct()->orderBy('tipo')->pluck('tipo'),
            'specialties' => Specialist::query()
                ->where('ativo', true)
                ->whereHas('hospital', fn ($hospitals) => $hospitals->where('status', 'aprovado'))
                ->whereNotNull('especialidade')->where('especialidade', '!=', '')
                ->distinct()->orderBy('especialidade')->pluck('especialidade'),
            'filters' => compact('search', 'province', 'municipality', 'type', 'specialty'),
            'hasFilters' => $hasSearch || $hasSelectionFilters,
            'emptyState' => $hasSearch && $hasSelectionFilters ? 'combined' : ($hasSearch ? 'search' : ($hasSelectionFilters ? 'filters' : 'empty')),
        ]);
    }

    public function publicShow(int $id): View
    {
        $hospital = Hospital::query()
            ->with([
                'specialists' => function ($query) {
                    $query->where('ativo', true)->orderBy('nome');
                },
            ])
            ->where('status', 'aprovado')
            ->findOrFail($id);

        $activeBloodRequests = $hospital->donationRequests()
            ->where('status', 'ativo')
            ->whereHas('hospital', fn ($query) => $query->where('status', 'aprovado'))
            ->with(['responses' => fn ($query) => $query->where('user_id', auth()->id())])
            ->latest()
            ->get(['id', 'hospital_id', 'blood_type', 'quantidade', 'urgencia', 'status', 'created_at']);

        return view('hospital.public-profile', [
            'hospital' => $hospital,
            'specialists' => $hospital->specialists,
            'activeBloodRequests' => $activeBloodRequests,
        ]);
    }

    private function resolveHospitalFromAuth(Request $request): Hospital
    {
        return $request->user()->hospital()->firstOrFail();
    }
}
