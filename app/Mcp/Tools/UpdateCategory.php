<?php

namespace App\Mcp\Tools;

use App\Models\Category;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('update_category')]
#[Description('Rename a category and/or change its description. Its readings keep pointing to it.')]
#[IsIdempotent]
class UpdateCategory extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'new_name' => ['sometimes', 'string', 'min:1', 'max:100'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);

        $category = Category::findByName($data['name']);

        if (! $category) {
            return Response::error("Category \"{$data['name']}\" does not exist.");
        }

        if (isset($data['new_name'])) {
            $newName = trim($data['new_name']);
            $clash = Category::findByName($newName);

            if ($clash && ! $clash->is($category)) {
                return Response::error("Category \"{$clash->name}\" already exists.");
            }

            $category->name = $newName;
        }

        if (array_key_exists('description', $data)) {
            $category->description = $data['description'];
        }

        $category->save();

        return Response::json(['updated' => true, 'category' => $category->only('id', 'name', 'description')]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->required()->description('Current category name.'),
            'new_name' => $schema->string()->max(100)->description('New name.'),
            'description' => $schema->string()->max(2000)->description('New description (empty string clears it).'),
        ];
    }
}
