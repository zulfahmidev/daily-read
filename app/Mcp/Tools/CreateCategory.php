<?php

namespace App\Mcp\Tools;

use App\Models\Category;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;

#[Name('create_category')]
#[Description('Create a category. The optional description tells the writer what readings in this category should be like.')]
class CreateCategory extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $name = trim($data['name']);

        if ($existing = Category::findByName($name)) {
            return Response::error("Category \"{$existing->name}\" already exists (id {$existing->id}).");
        }

        $category = Category::create(['name' => $name, 'description' => $data['description'] ?? null]);

        return Response::json(['created' => true, 'category' => $category->only('id', 'name', 'description')]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->required()->max(100)->description('Category name, e.g. News.'),
            'description' => $schema->string()->max(2000)->description('What readings in this category should cover and how.'),
        ];
    }
}
