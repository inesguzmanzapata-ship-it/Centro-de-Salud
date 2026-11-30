<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class PushNotificationService
{
    public function sendToPatient(
        User $patient,
        string $title,
        string $body,
        string $url = '/mis-citas'
    ): void {
        if (!$patient->hasRole('patient')) {
            return;
        }

        $subscriptions = $patient->pushSubscriptions;

        if ($subscriptions->isEmpty()) {
            Log::warning('El paciente no tiene dispositivos registrados.', [
                'user_id' => $patient->id,
            ]);
            return;
        }

        $auth = [
            'VAPID' => [
                'subject' => 'mailto:admin@centrosalud.local',
                'publicKey' => config('services.webpush.public_key'),
                'privateKey' => config('services.webpush.private_key'),
            ],
        ];

        $webPush = new WebPush($auth);

        foreach ($subscriptions as $savedSubscription) {
            $subscription = Subscription::create([
                'endpoint' => $savedSubscription->endpoint,
                'publicKey' => $savedSubscription->public_key,
                'authToken' => $savedSubscription->auth_token,
                'contentEncoding' => $savedSubscription->content_encoding,
            ]);

            $webPush->queueNotification(
                $subscription,
                json_encode([
                    'title' => $title,
                    'body' => $body,
                    'url' => $url,
                ], JSON_UNESCAPED_UNICODE)
            );
        }

        // Ejecutar el envío de las notificaciones.
        foreach ($webPush->flush() as $report) {

            if ($report->isSuccess()) {
                Log::info('Notificación push enviada correctamente.', [
                    'user_id' => $patient->id,
                ]);
            } else {
                Log::error('Error al enviar notificación push.', [
                    'user_id' => $patient->id,
                    'reason' => $report->getReason(),
                ]);
            }

            if ($report->isSubscriptionExpired()) {
                $patient->pushSubscriptions()
                    ->where('endpoint', $report->getEndpoint())
                    ->delete();
            }
        }
    }
}
