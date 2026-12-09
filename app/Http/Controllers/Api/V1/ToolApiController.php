<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Tool;
use App\Services\Analytics\AnalyticsService;
use App\Services\ToolRegistry\ToolRegistry;
use App\Services\UsageLimits\FairUseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ToolApiController extends Controller
{
    public function tools(Request $request): JsonResponse
    {
        if ($denied = $this->enforceScope($request, 'tools:read')) {
            return $denied;
        }

        $query = Tool::query()->with('category:id,name,slug')->published()->ordered();

        if ($cat = trim((string) $request->query('category', ''))) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $cat));
        }

        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%");
            });
        }

        $tools = $query->paginate(25)->through(fn (Tool $t) => [
            'slug' => $t->slug,
            'name' => $t->name,
            'short_description' => $t->short_description,
            'tool_type' => $t->tool_type,
            'access_level' => 'free',
            'category' => $t->category ? ['name' => $t->category->name, 'slug' => $t->category->slug] : null,
            'url' => route('tools.show', $t->slug),
        ]);

        return response()->json(['success' => true, 'data' => $tools]);
    }

    public function show(string $slug, Request $request, ToolRegistry $registry): JsonResponse
    {
        if ($denied = $this->enforceScope($request, 'tools:read')) {
            return $denied;
        }

        $tool = Tool::query()->with('category:id,name,slug')->published()->where('slug', $slug)->firstOrFail();
        $impl = $registry->has($tool->slug) ? $registry->resolve($tool->slug) : null;

        return response()->json([
            'success' => true,
            'data' => [
                'slug' => $tool->slug,
                'name' => $tool->name,
                'short_description' => $tool->short_description,
                'category' => $tool->category,
                'access_level' => 'free',
                'input_schema' => $impl ? $impl->getInputSchema() : ($tool->input_schema ?? []),
                'methodology' => $impl?->getMetadata()['methodology'] ?? $tool->description,
            ],
        ]);
    }

    public function execute(string $slug, Request $request, ToolRegistry $registry, FairUseService $fairUse, AnalyticsService $analytics): JsonResponse
    {
        if ($denied = $this->enforceScope($request, 'tools:execute')) {
            return $denied;
        }

        $tool = Tool::query()->published()->where('slug', $slug)->firstOrFail();

        if (! $registry->has($tool->slug)) {
            return response()->json(['success' => false, 'message' => 'Tool processor not registered.'], 501);
        }

        $user = $request->user();
        $identifier = $user ? 'user:'.$user->id : 'ip:'.hash('sha256', (string) $request->ip());
        $allowance = $fairUse->checkAllowance($tool, $user, $identifier);

        if (! ($allowance['allowed'] ?? true)) {
            return response()->json([
                'success' => false,
                'error' => 'fair_use_quota_exceeded',
                'message' => 'Daily fair-use limit reached for this resource-intensive tool. All tools remain free — quota resets daily.',
                'allowance' => $allowance,
            ], 429);
        }

        $impl = $registry->resolve($tool->slug);

        try {
            $result = $impl->run($request->all());
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'error' => 'validation_failed',
                'errors' => $e->errors(),
            ], 422);
        }

        $fairUse->consume($tool, $identifier, $user, null, $request->ip());
        $analytics->recordToolExecution($tool, $user?->id, null, $result['execution_time_ms'] ?? 1, 'success');

        return response()->json([
            'success' => true,
            'slug' => $tool->slug,
            'execution_time_ms' => $result['execution_time_ms'],
            'data' => $result['data'],
            'formatted' => $result['formatted'],
            'allowance' => $fairUse->checkAllowance($tool, $user, $identifier),
        ]);
    }

    public function categories(): JsonResponse
    {
        $categories = Category::query()
            ->active()
            ->roots()
            ->withCount(['tools as active_tools_count' => fn ($q) => $q->published()])
            ->ordered()
            ->get(['id', 'name', 'slug', 'description', 'icon']);

        return response()->json(['success' => true, 'data' => $categories]);
    }

    public function userHistory(Request $request): JsonResponse
    {
        if ($denied = $this->enforceScope($request, 'history:read')) {
            return $denied;
        }

        $logs = $request->user()
            ->toolUsageLogs()
            ->with('tool:id,name,slug')
            ->latest('created_at')
            ->paginate(20);

        return response()->json(['success' => true, 'data' => $logs]);
    }

    public function userFavorites(Request $request): JsonResponse
    {
        if ($denied = $this->enforceScope($request, 'history:read')) {
            return $denied;
        }

        $favorites = $request->user()
            ->favoriteTools()
            ->with('category:id,name,slug')
            ->get(['tools.id', 'tools.name', 'tools.slug', 'tools.short_description', 'tools.category_id']);

        return response()->json(['success' => true, 'data' => $favorites]);
    }

    public function usage(Request $request, FairUseService $fairUse): JsonResponse
    {
        $user = $request->user();
        $identifier = $user ? 'user:'.$user->id : 'ip:'.hash('sha256', (string) $request->ip());

        $quotas = Tool::query()
            ->published()
            ->get()
            ->filter(fn ($t) => ! empty($t->calculation_config['fair_use_key']))
            ->map(fn ($t) => [
                'tool_slug' => $t->slug,
                'tool_name' => $t->name,
                'allowance' => $fairUse->checkAllowance($t, $user, $identifier),
            ])
            ->values();

        return response()->json([
            'success' => true,
            'authenticated' => (bool) $user,
            'quotas' => $quotas,
        ]);
    }

    private function enforceScope(Request $request, string $requiredScope): ?JsonResponse
    {
        $apiKey = $request->attributes->get('api_key');
        if (! $apiKey) {
            return null;
        }

        $scopes = $apiKey->scopes ?? [];
        if (! in_array($requiredScope, $scopes, true)) {
            return response()->json([
                'success' => false,
                'error' => 'insufficient_scope',
                'message' => "API key lacks required scope [{$requiredScope}].",
            ], 403);
        }

        return null;
    }
}
