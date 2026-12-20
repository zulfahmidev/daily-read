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

#[Name('list_categories')]
#[Description('List all categories with how many readings each has and how many of them the owner liked.')]
#[IsReadOnly]
class ListCategories extends Tool
{
    public function handle(Request $request): Response
    {
        $categories = Reading::query()
            ->selectRaw('category, COUNT(*) as count, SUM(CASE WHEN liked THEN 1 ELSE 0 END) as liked_count')
            ->groupBy('category')
            ->orderByDesc('count')
            ->get()
            ->map(fn ($row) => [
                'category' => $row->category,
                'count' => (int) $row->count,
                'liked_count' => (int) $row->liked_count,
            ])->all();

        return Response::json(['categories' => $categories]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
