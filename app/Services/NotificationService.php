<?php

namespace App\Services;

use App\Models\User;
use App\Models\DirectDonation;
use App\Models\FacilitaVida\DonationRequest;
use App\Models\HelpRequest;
use App\Notifications\FacilitaDatabaseNotification;
use Illuminate\Support\Facades\DB;

class NotificationService
{
    public function notifyDirectDonation(DirectDonation $donation): void
    {
        if ($donation->status !== 'completed') {
            return;
        }

        $donation->loadMissing(['donor:id,name', 'recipient:id,name']);
        $donor = $donation->donor;
        $recipient = $donation->recipient;
        if (!$donor || !$recipient) {
            return;
        }

        $formattedAmount = number_format((float) $donation->amount, 2, ',', '.');
        $this->insertDirectDonationNotification(
            $donor,
            'donor',
            $donation,
            'Doação enviada',
            'A tua doação de '.$formattedAmount.' Kz para '.$recipient->name.' foi concluída.'
        );
        $this->insertDirectDonationNotification(
            $recipient,
            'recipient',
            $donation,
            'Recebeste uma doação',
            $donor->name.' enviou-te uma doação de '.$formattedAmount.' Kz.'
        );
    }

    private function insertDirectDonationNotification(User $user, string $role, DirectDonation $donation, string $title, string $message): void
    {
        $hex = substr(sha1('facilita:direct-donation:'.$donation->id.':'.$role), 0, 32);
        $hex[12] = '5';
        $hex[16] = dechex((hexdec($hex[16]) & 0x3) | 0x8);
        $id = substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-'.substr($hex, 12, 4).'-'.substr($hex, 16, 4).'-'.substr($hex, 20, 12);
        $now = now();

        DB::table('notifications')->insertOrIgnore([
            'id' => $id,
            'type' => FacilitaDatabaseNotification::class,
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => $user->id,
            'data' => json_encode([
                'kind' => 'direct_donation',
                'title' => $title,
                'message' => $message,
                'direct_donation_id' => $donation->id,
                'transfer_reference' => $donation->transfer_reference,
            ], JSON_THROW_ON_ERROR),
            'read_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function notifyInternal(User $user, string $titulo, string $mensagem, array $meta = []): void
    {
        $user->notify(new FacilitaDatabaseNotification(array_merge([
            'title' => $titulo,
            'message' => $mensagem,
            'kind' => 'internal',
        ], $meta)));
    }

    public function notifyMatchedDonors(DonationRequest $request, iterable $donors): void
    {
        $request->loadMissing('hospital:id,nome_oficial');
        foreach ($donors as $donor) {
            $notificationId = $this->stableNotificationId($donor->id, $request->id);
            $now = now();

            DB::table('notifications')->insertOrIgnore([
                'id' => $notificationId,
                'type' => FacilitaDatabaseNotification::class,
                'notifiable_type' => $donor->getMorphClass(),
                'notifiable_id' => $donor->id,
                'data' => json_encode([
                    'kind' => 'blood_request',
                    'title' => 'Sangue '.$request->blood_type.' necessário',
                    'message' => $request->hospital
                        ? $request->hospital->nome_oficial.' precisa de sangue '.$request->blood_type.'.'
                        : 'Um solicitante precisa de sangue '.$request->blood_type.' em '.($request->municipio ?: $request->provincia ?: 'uma região próxima').'.',
                    'donation_request_id' => $request->id,
                ], JSON_THROW_ON_ERROR),
                'read_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function notifySolidaritySubscribers(HelpRequest $request): int
    {
        if ($request->status !== 'active') return 0;
        $recipients = User::query()->where('type', 'user')
            ->where('receives_solidarity_notifications', true)
            ->where(function ($query) { $query->whereNull('is_admin')->orWhere('is_admin', false); })
            ->where('id', '!=', $request->user_id)->get(['id']);
        $created = 0;
        foreach ($recipients as $recipient) {
            $hex = substr(sha1('facilita:needy-request:'.$recipient->id.':'.$request->id), 0, 32);
            $hex[12] = '5';
            $hex[16] = dechex((hexdec($hex[16]) & 0x3) | 0x8);
            $id = substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-'.substr($hex, 12, 4).'-'.substr($hex, 16, 4).'-'.substr($hex, 20, 12);
            $now = now();
            $created += DB::table('notifications')->insertOrIgnore([
                'id' => $id, 'type' => FacilitaDatabaseNotification::class,
                'notifiable_type' => $recipient->getMorphClass(), 'notifiable_id' => $recipient->id,
                'data' => json_encode(['kind' => 'needy_request', 'title' => 'Pedido de ajuda: '.$request->category,
                    'message' => $request->title.' - '.$request->municipio.', '.$request->provincia,
                    'help_request_id' => $request->id], JSON_THROW_ON_ERROR),
                'read_at' => null, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        return $created;
    }
    private function stableNotificationId(int $userId, int $requestId): string
    {
        $hex = substr(sha1('facilita:blood-request:'.$userId.':'.$requestId), 0, 32);
        $hex[12] = '5';
        $hex[16] = dechex((hexdec($hex[16]) & 0x3) | 0x8);

        return substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-'.substr($hex, 12, 4).'-'.substr($hex, 16, 4).'-'.substr($hex, 20, 12);
    }

    public function queueSms(User $user, string $mensagem): void
    {
        // Estrutura base para futuro canal SMS.
    }

    public function queuePush(User $user, string $titulo, string $mensagem, array $meta = []): void
    {
        // Estrutura base para futuro canal push.
    }
}
