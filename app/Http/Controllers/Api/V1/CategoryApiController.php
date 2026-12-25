<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\ApiPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryApiController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Category::orderBy('type')->orderBy('name')->get();

        return response()->json([
            'data' => $categories->map(fn (Category $c): array => ApiPresenter::category($c))->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:expense,income'],
            'color' => ['nullable', 'string', 'max:20'],
            'icon' => ['nullable', 'string', 'max:50'],
        ]);

        $category = Category::create([
            'workspace_id' => $request->user()->current_workspace_id,
            'name' => $validated['name'],
            'type' => $validated['type'],
            'color' => $validated['color'] ?? '#2563EB',
            'icon' => $validated['icon'] ?? 'tag',
        ]);

        return response()->json([
            'message' => 'Categoria criada.',
            'data' => ApiPresenter::category($category),
        ], 201);
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        if ($category->workspace_id !== $request->user()->current_workspace_id) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:expense,income'],
            'color' => ['nullable', 'string', 'max:20'],
            'icon' => ['nullable', 'string', 'max:50'],
        ]);

        $category->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'color' => $validated['color'] ?? $category->color,
            'icon' => $validated['icon'] ?? $category->icon,
        ]);

        return response()->json([
            'message' => 'Categoria atualizada.',
            'data' => ApiPresenter::category($category->fresh()),
        ]);
    }

    public function destroy(Request $request, Category $category): JsonResponse
    {
        if ($category->workspace_id !== $request->user()->current_workspace_id) {
            abort(403);
        }

        if ($category->transactions()->exists()) {
            return response()->json([
                'message' => 'Esta categoria possui lançamentos vinculados e não pode ser excluída.',
            ], 422);
        }

        $category->delete();

        return response()->json(['message' => 'Categoria removida.']);
    }
}
