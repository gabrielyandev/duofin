<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Workspace;
use App\Services\WorkspaceInvitationService;
use App\Support\ApiPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorkspaceApiController extends Controller
{
    public function __construct(public WorkspaceInvitationService $invitationService) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $workspace = $user->currentWorkspace;

        $allWorkspaces = $user->workspaces()->get()->map(fn (Workspace $ws): array => [
            'id' => $ws->id,
            'name' => $ws->name,
            'mode' => $ws->mode ?? 'couple',
            'is_current' => $ws->id === $user->current_workspace_id,
        ])->values();

        return response()->json([
            'workspace' => ApiPresenter::workspace($workspace, $user),
            'workspaces' => $allWorkspaces,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'mode' => ['nullable', 'in:solo,couple'],
        ]);

        $user = $request->user();
        $workspace = $user->currentWorkspace;
        $mode = $validated['mode'] ?? $workspace->mode ?? 'couple';

        if ($mode === 'solo' && $workspace->users()->count() > 1) {
            return response()->json([
                'message' => 'Não é possível ativar o modo individual enquanto houver 2 membros conectados.',
            ], 422);
        }

        $workspace->update([
            'name' => $validated['name'],
            'mode' => $mode,
        ]);

        return response()->json([
            'message' => $mode === 'solo' ? 'Modo individual ativado.' : 'Workspace atualizado.',
            'workspace' => ApiPresenter::workspace($workspace->fresh(), $user),
        ]);
    }

    public function join(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'invite_code' => ['required', 'string', 'min:8', 'max:8'],
        ]);

        $workspace = $this->invitationService->joinWorkspace($request->user(), $validated['invite_code']);

        return response()->json([
            'message' => "Você entrou no workspace {$workspace->name}.",
            'workspace' => ApiPresenter::workspace($workspace->fresh(), $request->user()),
        ]);
    }

    public function regenerateCode(Request $request): JsonResponse
    {
        $user = $request->user();
        $workspace = $user->currentWorkspace;

        if (! $workspace || ! $user->isOwnerOfCurrentWorkspace()) {
            abort(403);
        }

        $code = $this->invitationService->regenerateInviteCode($workspace);

        return response()->json([
            'message' => 'Novo código gerado.',
            'invite_code' => $code,
        ]);
    }

    public function switch(Request $request, Workspace $workspace): JsonResponse
    {
        $user = $request->user();

        if (! $user->isInWorkspace($workspace)) {
            abort(403);
        }

        $user->current_workspace_id = $workspace->id;
        $user->save();

        return response()->json([
            'message' => "Alternado para {$workspace->name}.",
            'workspace' => ApiPresenter::workspace($workspace->fresh(), $user),
        ]);
    }
}
