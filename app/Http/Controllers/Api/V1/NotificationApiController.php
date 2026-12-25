<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\DeviceToken;
use App\Services\CoupleNotificationService;
use App\Support\ApiPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationApiController extends Controller
{
    public function __construct(public CoupleNotificationService $notifications) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $items = $user->appNotifications()
            ->latest()
            ->limit(30)
            ->get()
            ->map(fn (AppNotification $n): array => ApiPresenter::notification($n))
            ->values();

        return response()->json([
            'notifications' => $items,
            'unread_count' => $user->appNotifications()->whereNull('read_at')->count(),
            'registered_devices' => $user->deviceTokens()->count(),
        ]);
    }

    public function markAsRead(Request $request, AppNotification $notification): JsonResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            abort(403);
        }

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        return response()->json([
            'ok' => true,
            'unread_count' => $request->user()->appNotifications()->whereNull('read_at')->count(),
        ]);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        $request->user()
            ->appNotifications()
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['ok' => true, 'unread_count' => 0]);
    }

    /**
     * Register or refresh a native mobile push token (Expo / FCM / APNs).
     */
    public function registerDeviceToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'platform' => ['nullable', 'in:android,ios'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        DeviceToken::updateOrCreate(
            ['token' => $validated['token']],
            [
                'user_id' => $request->user()->id,
                'platform' => $validated['platform'] ?? 'android',
                'device_name' => $validated['device_name'] ?? null,
                'last_used_at' => now(),
            ]
        );

        return response()->json([
            'ok' => true,
            'message' => 'Notificações nativas ativadas neste aparelho.',
        ]);
    }

    public function removeDeviceToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:255'],
        ]);

        $request->user()->deviceTokens()->where('token', $validated['token'])->delete();

        return response()->json(['ok' => true]);
    }

    public function sendTest(Request $request): JsonResponse
    {
        $user = $request->user();

        $this->notifications->notifyUser(
            user: $user,
            type: 'system_test',
            title: 'DuoFin conectado',
            body: 'Notificações nativas ativas! Avisaremos sobre lançamentos e vencimentos.',
            url: '/dashboard',
            workspaceId: $user->current_workspace_id
        );

        return response()->json([
            'ok' => true,
            'message' => 'Notificação de teste enviada.',
            'devices_count' => $user->deviceTokens()->count(),
        ]);
    }
}
