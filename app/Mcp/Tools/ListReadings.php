<?php

namespace App\Mcp\Tools;

use App\Models\Reading;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_readings')]
#[Description('List readings, newest first, without full content (use get_reading for that). Filter by title search, category, liked, and date range.')]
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
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $paginator = Reading::query()
            ->search($data['search'] ?? null)
            ->when(isset($data['category']), fn ($q) => $q->where('category', $data['category']))
            ->when(isset($data['liked']), fn ($q) => $q->where('liked', (bool) $data['liked']))
            ->when(isset($data['date_from']), fn ($q) => $q->whereDate('date', '>=', $data['date_from']))
            ->when(isset($data['date_to']), fn ($q) => $q->whereDate('date', '<=', $data['date_to']))
            ->orderByDesc('date')->orderByDesc('id')
            ->paginate(perPage: $data['per_page'] ?? 20, page: $data['page'] ?? 1);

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
            'category' => $schema->string()->description('Exact category name.'),
            'liked' => $schema->boolean()->description('true = only readings the owner liked; false = only not liked.'),
            'date_from' => $schema->string()->format('date')->description('Inclusive start date, YYYY-MM-DD.'),
            'date_to' => $schema->string()->format('date')->description('Inclusive end date, YYYY-MM-DD.'),
            'page' => $schema->integer()->min(1)->description('Page number (default 1).'),
            'per_page' => $schema->integer()->min(1)->max(100)->description('Items per page (default 20, max 100).'),
        ];
    }
}
