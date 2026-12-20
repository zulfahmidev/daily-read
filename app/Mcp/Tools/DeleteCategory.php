<?php

namespace App\Mcp\Tools;

use App\Models\Category;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('delete_category')]
#[Description('Delete a category. If it still has readings, pass move_to (another category name) to move them first; readings are never deleted by this tool.')]
#[IsDestructive]
class DeleteCategory extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'move_to' => ['nullable', 'string', 'max:100'],
        ]);

        $category = Category::findByName($data['name']);

        if (! $category) {
            return Response::error("Category \"{$data['name']}\" does not exist.");
        }

        $count = $category->readings()->count();
        $target = null;

        if ($count > 0) {
            if (blank($data['move_to'] ?? null)) {
                return Response::error("Category \"{$category->name}\" still has {$count} reading(s). Pass move_to with another category name to move them first.");
            }

            $target = Category::findByName($data['move_to']);

            if (! $target || $target->is($category)) {
                return Response::error("move_to category \"{$data['move_to']}\" does not exist or is the same category.");
            }
        }

        DB::transaction(function () use ($category, $target) {
            if ($target) {
                $category->readings()->update(['category_id' => $target->id]);
            }
            $category->delete();
        });

        return Response::json(['deleted' => true, 'name' => $category->name, 'moved' => $count, 'moved_to' => $target?->name]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->required()->description('Category to delete.'),
            'move_to' => $schema->string()->description('Category that receives its readings (required if it has any).'),
        ];
    }
}
