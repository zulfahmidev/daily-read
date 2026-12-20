<?php

namespace App\Mcp\Tools;

use App\Models\Category;
use App\Models\ReadingState;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_categories')]
#[Description('List all categories with their description (the owner\'s guidance for what to write there), number of readings, total likes and total reads across all readers.')]
#[IsReadOnly]
class ListCategories extends Tool
{
    public function handle(Request $request): Response
    {
        $totals = fn (string $condition) => ReadingState::query()
            ->join('readings', 'readings.id', '=', 'reading_user.reading_id')
            ->whereRaw($condition)
            ->groupBy('readings.category_id')
            ->selectRaw('readings.category_id, COUNT(*) as total')
            ->pluck('total', 'category_id');

        $likes = $totals('reading_user.liked = 1');
        $reads = $totals('reading_user.read_at IS NOT NULL');

        $categories = Category::withCount('readings')->orderBy('name')->get()
            ->map(fn (Category $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'description' => $c->description,
                'reading_count' => (int) $c->readings_count,
                'like_count' => (int) ($likes[$c->id] ?? 0),
                'read_count' => (int) ($reads[$c->id] ?? 0),
            ])->all();

        return Response::json(['categories' => $categories]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
