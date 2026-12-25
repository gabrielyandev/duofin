<?php

namespace App\Services;

use App\Models\DeviceToken;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ExpoPushService
{
    private const EXPO_PUSH_ENDPOINT = 'https://exp.host/--/api/v2/push/send';

    /**
     * Deliver a native push notification to Expo Push tokens (Android FCM & iOS APNs).
     *
     * @param  Collection<int, DeviceToken>  $tokens
     * @param  array<string, mixed>  $data
     */
    public function sendToTokens(Collection $tokens, string $title, string $body, array $data = []): int
    {
        $validTokens = $tokens
            ->filter(fn (DeviceToken $dt): bool => str_starts_with($dt->token, 'ExponentPushToken[') || str_starts_with($dt->token, 'ExpoPushToken['))
            ->values();

        if ($validTokens->isEmpty()) {
            return 0;
        }

        $messages = $validTokens->map(fn (DeviceToken $dt): array => [
            'to' => $dt->token,
            'title' => $title,
            'body' => $body,
            'sound' => 'default',
            'priority' => 'high',
            'channelId' => 'duofin-alerts',
            'data' => $data,
        ])->all();

        try {
            $response = Http::timeout(8)
                ->acceptJson()
                ->asJson()
                ->post(self::EXPO_PUSH_ENDPOINT, $messages);

            if (! $response->successful()) {
                Log::warning('Expo Push API error', [
                    'status' => $response->status(),
                    'body' => mb_substr($response->body(), 0, 300),
                ]);

                return 0;
            }

            $tickets = $response->json('data', []);
            $delivered = 0;

            foreach ($tickets as $index => $ticket) {
                if (($ticket['status'] ?? null) === 'ok') {
                    $delivered++;

                    continue;
                }

                $errorType = $ticket['details']['error'] ?? null;
                if ($errorType === 'DeviceNotRegistered' && isset($validTokens[$index])) {
                    $validTokens[$index]->delete();
                }
            }

            return $delivered;
        } catch (\Throwable $e) {
            Log::warning('Expo Push delivery exception', [
                'error' => $e->getMessage(),
            ]);

            return 0;
        }
    }
}
