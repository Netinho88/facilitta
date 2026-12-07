<?php

namespace App\Http\Controllers\FacilitaVida;

use App\Http\Controllers\Controller;
use App\Models\FacilitaVida\DonationHistory;
use App\Models\FacilitaVida\DonationRequest;
use App\Models\FacilitaVida\DonationResponse;
use App\Services\HospitalService;
use App\Services\NotificationService;
use App\Services\SolidarityPointService;
use Illuminate\Http\Request;

class DonationResponseController extends Controller
{
    public function __construct(
        private SolidarityPointService $pointService,
        private HospitalService $hospitalService,
        private NotificationService $notificationService
    ) {
    }

    public function store(Request $request, DonationRequest $donationRequest)
    {
        $user = $request->user();

        abort_unless($donationRequest->status === 'ativo', 422, 'Pedido nao esta ativo.');
        abort_unless($user->is_donor, 422, 'Ative o modo doador para responder.');
        abort_unless($user->disponivel_emergencia, 422, 'Ative a disponibilidade para emergencia antes de responder.');
        abort_if(empty($user->blood_type ?: $user->blood_group), 422, 'Defina o seu grupo sanguineo antes de responder ao pedido.');

        $response = DonationResponse::query()->firstOrCreate(
            [
                'donation_request_id' => $donationRequest->id,
                'user_id' => $user->id,
            ],
            [
                'status' => 'interessado',
            ]
        );

        if ($response->wasRecentlyCreated) {
            $this->pointService->addPoints($user, 50, 'resposta_emergencia', $response->id);
        }

        $requestOwner = $donationRequest->hospital?->user ?? $donationRequest->requester;
        if ($requestOwner) {
            $this->notificationService->notifyInternal(
                $requestOwner,
                'Novo doador interessado',
                'Um doador manifestou interesse no pedido de sangue.',
                ['kind' => 'donation_response', 'donation_request_id' => $donationRequest->id]
            );
        }

        return back()->with('status', 'Resposta registrada. Obrigado por ajudar!');
    }

    public function updateStatus(Request $request, DonationResponse $donationResponse)
    {
        $donationRequest = $donationResponse->donationRequest;
        $isHospitalOwner = $donationRequest->hospital_id
            && $request->user()->hospital()->whereKey($donationRequest->hospital_id)->exists();
        $isPersonalOwner = $donationRequest->requester_user_id === $request->user()->id;
        abort_unless($isHospitalOwner || $isPersonalOwner, 403);

        $validated = $request->validate([
            'status' => ['required', 'in:interessado,confirmado,cancelado'],
        ]);

        $donationResponse->update(['status' => $validated['status']]);

        return $isHospitalOwner
            ? redirect()->route('hospital.emergencies.index')->with('status', 'Status da resposta atualizado.')
            : redirect()->route('blood.requests.show', $donationRequest)->with('status', 'Status da resposta atualizado.');
    }

    public function confirmDonation(Request $request, DonationResponse $donationResponse)
    {
        $hospital = $request->user()->hospital()->firstOrFail();
        abort_unless($donationResponse->donationRequest->hospital_id === $hospital->id, 403);

        if ($donationResponse->status === 'confirmado') {
            return redirect()->route('hospital.emergencies.index')->with('status', 'Resposta ja confirmada.');
        }

        $donationResponse->update(['status' => 'confirmado']);

        $existingHistory = DonationHistory::query()
            ->where('user_id', $donationResponse->user_id)
            ->where('hospital_id', $hospital->id)
            ->where('blood_type', $donationResponse->donationRequest->blood_type)
            ->whereDate('data_doacao', now()->toDateString())
            ->exists();

        if (!$existingHistory) {
            DonationHistory::create([
                'user_id' => $donationResponse->user_id,
                'hospital_id' => $hospital->id,
                'blood_type' => $donationResponse->donationRequest->blood_type,
                'data_doacao' => now()->toDateString(),
                'confirmado_por' => $request->user()->id,
            ]);
        }

        $donor = $donationResponse->user;
        $donor->update(['ultima_doacao' => now()->toDateString()]);

        if (!$existingHistory) {
            $this->pointService->addPoints($donor, 100, 'doacao_confirmada', $donationResponse->id);
        }

        $this->hospitalService->logAction(
            $hospital,
            'confirmar_doacao',
            $donor->id,
            'Doacao confirmada para pedido '.$donationResponse->donation_request_id
        );

        return redirect()->route('hospital.emergencies.index')->with('status', 'Doacao confirmada e historico atualizado.');
    }
}
