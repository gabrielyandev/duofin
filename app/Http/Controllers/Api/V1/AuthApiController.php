<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Category;
use App\Models\User;
use App\Models\Workspace;
use App\Services\WorkspaceInvitationService;
use App\Support\ApiPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;

class AuthApiController extends Controller
{
    public function __construct(public WorkspaceInvitationService $invitationService) {}

    /**
     * Authenticate mobile user and issue a Sanctum personal access token.
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        $user = User::where('email', mb_strtolower(trim($validated['email'])))->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['E-mail ou senha incorretos.'],
            ]);
        }

        $workspace = $this->ensureWorkspace($user);
        $tokenName = trim((string) ($validated['device_name'] ?? 'duofin-mobile')) ?: 'duofin-mobile';
        $token = $user->createToken($tokenName)->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => ApiPresenter::user($user),
            'workspace' => ApiPresenter::workspace($workspace, $user),
            'unread_notifications' => $user->appNotifications()->whereNull('read_at')->count(),
        ]);
    }

    /**
     * Register a new user (solo or couple mode) and issue a Sanctum token.
     */
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'workspace_mode' => ['nullable', 'in:solo,couple'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        $mode = $validated['workspace_mode'] ?? 'solo';

        [$user, $workspace] = DB::transaction(function () use ($validated, $mode): array {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);

            $firstName = explode(' ', trim($validated['name']))[0];
            $workspace = Workspace::create([
                'name' => 'Finanças de '.$firstName,
                'invite_code' => $this->invitationService->generateUniqueInviteCode(),
                'mode' => $mode,
            ]);

            $workspace->users()->attach($user->id, ['role' => 'owner']);
            $user->current_workspace_id = $workspace->id;
            $user->save();

            $defaults = [
                ['name' => 'Moradia', 'type' => 'expense', 'color' => '#6366f1', 'icon' => 'home'],
                ['name' => 'Mercado', 'type' => 'expense', 'color' => '#10b981', 'icon' => 'shopping-cart'],
                ['name' => 'Transporte', 'type' => 'expense', 'color' => '#f59e0b', 'icon' => 'car'],
                ['name' => 'Saúde', 'type' => 'expense', 'color' => '#ef4444', 'icon' => 'activity'],
                ['name' => 'Lazer', 'type' => 'expense', 'color' => '#8b5cf6', 'icon' => 'film'],
                ['name' => 'Assinaturas', 'type' => 'expense', 'color' => '#06b6d4', 'icon' => 'tv'],
                ['name' => 'Salário', 'type' => 'income', 'color' => '#10b981', 'icon' => 'briefcase'],
            ];

            foreach ($defaults as $cat) {
                Category::create(array_merge($cat, ['workspace_id' => $workspace->id]));
            }

            Account::create([
                'workspace_id' => $workspace->id,
                'name' => 'Conta Corrente',
                'initial_balance' => 0.00,
                'color' => '#2563EB',
            ]);

            return [$user, $workspace];
        });

        $tokenName = trim((string) ($validated['device_name'] ?? 'duofin-mobile')) ?: 'duofin-mobile';
        $token = $user->createToken($tokenName)->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => ApiPresenter::user($user),
            'workspace' => ApiPresenter::workspace($workspace, $user),
            'unread_notifications' => 0,
        ], 201);
    }

    /**
     * Return the currently authenticated mobile user and workspace context.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $workspace = $this->ensureWorkspace($user);

        return response()->json([
            'user' => ApiPresenter::user($user),
            'workspace' => ApiPresenter::workspace($workspace, $user),
            'unread_notifications' => $user->appNotifications()->whereNull('read_at')->count(),
        ]);
    }

    /**
     * Revoke the active Sanctum token and optionally detach a native push token.
     */
    public function logout(Request $request): JsonResponse
    {
        $pushToken = $request->input('device_token');
        if (is_string($pushToken) && $pushToken !== '') {
            $request->user()->deviceTokens()->where('token', $pushToken)->delete();
        }

        $request->user()->currentAccessToken()?->delete();

        return response()->json(['ok' => true]);
    }

    private function ensureWorkspace(User $user): Workspace
    {
        $workspace = $user->currentWorkspace ?? $user->workspaces()->first();

        if (! $workspace) {
            $firstName = explode(' ', trim($user->name))[0];
            $workspace = Workspace::create([
                'name' => 'Finanças de '.$firstName,
                'invite_code' => $this->invitationService->generateUniqueInviteCode(),
                'mode' => 'solo',
            ]);
            $workspace->users()->attach($user->id, ['role' => 'owner']);
        }

        if ($user->current_workspace_id !== $workspace->id) {
            $user->current_workspace_id = $workspace->id;
            $user->save();
        }

        return $workspace;
    }
}
