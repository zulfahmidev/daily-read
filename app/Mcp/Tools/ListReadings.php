<?php

namespace App\Mcp\Tools;

use App\Models\Category;
use App\Models\Reading;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_readings')]
#[Description('List readings (newest first by default) with excerpts, like_count and read_count across all users. Use get_reading for full content. Filter by title search, category, liked, and date range; sort by newest or most_liked.')]
#[IsReadOnly]
class ListReadings extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'liked' => ['nullable', 'boolean'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d'],
            'sort' => ['nullable', 'in:newest,most_liked'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Reading::query()->with('category')->withStats()->search($data['search'] ?? null);

        if (isset($data['category'])) {
            $query->where('category_id', Category::findByName($data['category'])?->id ?? 0);
        }

        if (isset($data['liked'])) {
            $data['liked']
                ? $query->whereHas('states', fn ($q) => $q->where('liked', true))
                : $query->whereDoesntHave('states', fn ($q) => $q->where('liked', true));
        }

        $query
            ->when(isset($data['date_from']), fn ($q) => $q->whereDate('date', '>=', $data['date_from']))
            ->when(isset($data['date_to']), fn ($q) => $q->whereDate('date', '<=', $data['date_to']))
            ->when(($data['sort'] ?? 'newest') === 'most_liked', fn ($q) => $q->orderByDesc('like_count'))
            ->orderByDesc('date')->orderByDesc('id');

        $paginator = $query->paginate(perPage: $data['per_page'] ?? 20, page: $data['page'] ?? 1);

        return Response::json([
            'readings' => $paginator->getCollection()->map(fn (Reading $r) => $r->toMcpArray(false))->all(),
            'page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->description('Case-insensitive search in titles.'),
            'category' => $schema->string()->description('Category name (case-insensitive).'),
            'liked' => $schema->boolean()->description('true = liked by at least one reader; false = liked by nobody.'),
            'date_from' => $schema->string()->format('date')->description('Inclusive start date, YYYY-MM-DD.'),
            'date_to' => $schema->string()->format('date')->description('Inclusive end date, YYYY-MM-DD.'),
            'sort' => $schema->string()->enum(['newest', 'most_liked'])->description('Default newest.'),
            'page' => $schema->integer()->min(1)->description('Page number (default 1).'),
            'per_page' => $schema->integer()->min(1)->max(100)->description('Items per page (default 20, max 100).'),
        ];
    }
}
