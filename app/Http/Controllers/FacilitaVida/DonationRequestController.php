<?php

namespace App\Http\Controllers\FacilitaVida;

use App\Http\Controllers\Controller;
use App\Models\FacilitaVida\DonationRequest;
use App\Models\User;
use App\Services\BloodMatchingService;
use App\Services\HospitalService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class DonationRequestController extends Controller
{
    public function __construct(
        private HospitalService $hospitalService,
        private BloodMatchingService $bloodMatchingService,
        private NotificationService $notificationService
    ) {}

    public function index(Request $request): View
    {
        $hospital = $request->user()->hospital()->firstOrFail();

        return view('hospital.emergencies', [
            'hospital' => $hospital,
            'requests' => $hospital->donationRequests()->with(['responses.user.userLevel'])->latest()->paginate(20),
        ]);
    }

    public function bloodDashboard(Request $request): View
    {
        $recentBloodRequests = DonationRequest::query()
            ->where('status', 'ativo')
            ->where(function ($query) {
                $query->whereHas('hospital', fn ($hospital) => $hospital->where('status', 'aprovado'))
                    ->orWhereNotNull('requester_user_id');
            })
            ->with(['hospital:id,nome_oficial,provincia,municipio', 'requester:id'])
            ->withCount('responses')
            ->latest()
            ->limit(6)
            ->get();

        return view('dashboard.blood', compact('recentBloodRequests'));
    }

    public function browse(Request $request): View
    {
        $requests = DonationRequest::query()
            ->where('status', 'ativo')
            ->where(function ($query) {
                $query->whereHas('hospital', fn ($hospital) => $hospital->where('status', 'aprovado'))
                    ->orWhereNotNull('requester_user_id');
            })
            ->with(['hospital:id,nome_oficial,provincia,municipio', 'requester:id'])
            ->withCount('responses')
            ->latest()
            ->paginate(12);

        return view('blood.requests.index', compact('requests'));
    }

    public function createPersonal(Request $request): View
    {
        abort_unless(in_array($request->user()->type, ['user', 'needy'], true), 403);

        return view('blood.requests.create', ['user' => $request->user()]);
    }

    public function storePersonal(Request $request)
    {
        $user = $request->user();
        abort_unless(in_array($user->type, ['user', 'needy'], true), 403);

        $validated = $request->validate([
            'blood_type' => ['required', 'in:A+,A-,B+,B-,AB+,AB-,O+,O-'],
            'quantidade' => ['required', 'integer', 'min:1', 'max:20'],
            'urgencia' => ['required', 'in:normal,urgente,emergencia'],
            'provincia' => ['required', 'string', 'max:120'],
            'municipio' => ['required', 'string', 'max:120'],
            'mensagem' => ['nullable', 'string', 'max:1000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $latitude = $validated['latitude'] ?? $user->latitude;
        $longitude = $validated['longitude'] ?? $user->longitude;
        if ($latitude === null || $longitude === null) {
            throw ValidationException::withMessages([
                'latitude' => 'Indique uma localização aproximada para encontrar doadores próximos. As coordenadas não serão exibidas publicamente.',
            ]);
        }

        $donationRequest = DonationRequest::create([
            'requester_user_id' => $user->id,
            'blood_type' => $validated['blood_type'],
            'quantidade' => $validated['quantidade'],
            'urgencia' => $validated['urgencia'],
            'provincia' => $validated['provincia'],
            'municipio' => $validated['municipio'],
            'latitude' => $latitude,
            'longitude' => $longitude,
            'mensagem' => $validated['mensagem'] ?? null,
            'status' => 'ativo',
        ]);

        $candidates = $this->bloodMatchingService->matchDonorsForRequest($donationRequest);
        $this->notificationService->notifyMatchedDonors($donationRequest, $candidates);

        $candidateCount = $candidates->count();

        return redirect()->route('blood.requests.show', $donationRequest)
            ->with('status', 'Pedido publicado. '.$candidateCount.' doador(es) compatível(is) notificado(s).');
    }

    public function show(Request $request, DonationRequest $donationRequest): View
    {
        abort_unless($donationRequest->status === 'ativo', 404);
        if ($donationRequest->hospital_id) {
            abort_unless($donationRequest->hospital?->isApproved(), 404);
        } else {
            abort_unless($donationRequest->requester_user_id, 404);
        }

        $donationRequest->load([
            'hospital:id,nome_oficial,provincia,municipio,status',
            'requester:id',
            'responses' => fn ($query) => $query->where('user_id', $request->user()->id),
        ]);
        $isOwner = $donationRequest->hospital
            ? $request->user()->hospital()->whereKey($donationRequest->hospital_id)->exists()
            : $donationRequest->requester_user_id === $request->user()->id;
        if ($isOwner) {
            $donationRequest->load(['responses.user:id,name']);
        }

        return view('blood.requests.show', compact('donationRequest', 'isOwner'));
    }

    public function store(Request $request)
    {
        $hospital = $request->user()->hospital()->firstOrFail();
        abort_unless($hospital->status === 'aprovado', 403, 'O hospital precisa estar aprovado para criar pedidos de sangue.');

        $validated = $request->validate([
            'blood_type' => ['required', 'in:A+,A-,B+,B-,AB+,AB-,O+,O-'],
            'quantidade' => ['required', 'integer', 'min:1'],
            'urgencia' => ['required', 'in:normal,urgente,emergencia'],
            'mensagem' => ['nullable', 'string', 'max:2000'],
        ]);

        $validated['hospital_id'] = $hospital->id;
        $validated['status'] = 'ativo';

        $donationRequest = DonationRequest::create($validated);

        $candidates = $this->bloodMatchingService->matchDonors(
            $hospital->id,
            $donationRequest->blood_type,
            $donationRequest->urgencia,
            true
        );
        $this->notificationService->notifyMatchedDonors($donationRequest, $candidates);

        $this->hospitalService->logAction($hospital, 'criar_emergencia', null, 'Pedido de emergencia criado.');

        return redirect()->route('hospital.emergencies.index')->with('status', 'Pedido de emergencia criado.');
    }

    public function close(Request $request, DonationRequest $donationRequest)
    {
        $hospital = $request->user()->hospital()->firstOrFail();
        abort_unless($donationRequest->hospital_id === $hospital->id, 403);

        $donationRequest->update(['status' => 'encerrado']);

        $this->hospitalService->logAction($hospital, 'encerrar_emergencia', null, 'Pedido de emergencia encerrado.');

        return redirect()->route('hospital.emergencies.index')->with('status', 'Pedido encerrado com sucesso.');
    }

    public function match(Request $request, DonationRequest $donationRequest): View
    {
        $hospital = $request->user()->hospital()->firstOrFail();
        abort_unless($donationRequest->hospital_id === $hospital->id, 403);

        $donors = $this->bloodMatchingService->matchDonors(
            $hospital->id,
            $donationRequest->blood_type,
            $donationRequest->urgencia
        );
        $this->notificationService->notifyMatchedDonors($donationRequest, $donors);

        return view('hospital.emergency-match', [
            'hospital' => $hospital,
            'donationRequest' => $donationRequest,
            'donors' => $donors,
        ]);
    }
}
