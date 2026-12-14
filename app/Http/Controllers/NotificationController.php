<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\PushSubscription;
use App\Services\CoupleNotificationService;
use App\Services\WebPushService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(
        public WebPushService $webPush,
        public CoupleNotificationService $notifications
    ) {}

    /**
     * List recent notifications and push status for the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $items = $user->appNotifications()
            ->latest()
            ->limit(15)
            ->get()
            ->map(fn (AppNotification $item): array => [
                'id' => $item->id,
                'type' => $item->type,
                'title' => $item->title,
                'body' => $item->body,
                'url' => $item->url ?? '/dashboard',
                'read' => $item->read_at !== null,
                'time_ago' => $item->created_at?->diffForHumans() ?? '',
            ]);

        return response()->json([
            'notifications' => $items,
            'unread_count' => $user->appNotifications()->whereNull('read_at')->count(),
            'vapid_public_key' => $this->webPush->getPublicKey(),
            'has_push_subscription' => $user->pushSubscriptions()->exists(),
        ]);
    }

    /**
     * Mark a single notification as read.
     */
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

    /**
     * Mark all unread notifications as read for the authenticated user.
     */
    public function markAllAsRead(Request $request): JsonResponse
    {
        $request->user()
            ->appNotifications()
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json([
            'ok' => true,
            'unread_count' => 0,
        ]);
    }

    /**
     * Store or update a browser Web Push subscription for the current user.
     */
    public function subscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'url', 'max:2000'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'content_encoding' => ['nullable', 'string', 'max:32'],
        ]);

        $endpointHash = hash('sha256', $validated['endpoint']);

        PushSubscription::updateOrCreate(
            ['endpoint_hash' => $endpointHash],
            [
                'user_id' => $request->user()->id,
                'endpoint' => $validated['endpoint'],
                'public_key' => $validated['keys']['p256dh'],
                'auth_token' => $validated['keys']['auth'],
                'content_encoding' => $validated['content_encoding'] ?? 'aes128gcm',
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 160),
            ]
        );

        return response()->json([
            'ok' => true,
            'message' => 'Notificações push ativadas neste dispositivo.',
        ]);
    }

    /**
     * Remove a browser Web Push subscription for the current user.
     */
    public function unsubscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'string', 'max:2000'],
        ]);

        $request->user()
            ->pushSubscriptions()
            ->where('endpoint_hash', hash('sha256', $validated['endpoint']))
            ->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Notificações push desativadas neste dispositivo.',
        ]);
    }

    /**
     * Send a test notification (in-app + Web Push) so the user can confirm delivery immediately.
     */
    public function sendTest(Request $request): JsonResponse
    {
        $user = $request->user();
        $subscriptionsCount = $user->pushSubscriptions()->count();

        $this->notifications->notifyUser(
            user: $user,
            type: 'system_test',
            title: 'DuoFin conectado',
            body: 'Suas notificações do casal e alertas de vencimento estão ativos neste dispositivo.',
            url: '/dashboard',
            workspaceId: $user->current_workspace_id
        );

        $message = $subscriptionsCount > 0
            ? "Notificação push enviada para {$subscriptionsCount} aparelho(s)."
            : 'Alerta salvo no sininho. Toque em "Ativar alertas" para receber na barra do celular.';

        return response()->json([
            'ok' => true,
            'subscriptions_count' => $subscriptionsCount,
            'message' => $message,
        ]);
    }
}
