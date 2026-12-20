<?php

namespace App\Mcp\Tools;

use App\Mcp\Concerns\ResolvesCategories;
use App\Models\Reading;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('update_reading')]
#[Description('Update a reading. Only the fields you pass are changed. Likes and read status belong to readers and cannot be changed here.')]
#[IsIdempotent]
class UpdateReading extends Tool
{
    use ResolvesCategories;

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'id' => ['required', 'integer'],
            'title' => ['sometimes', 'string', 'min:1', 'max:255'],
            'category' => ['sometimes', 'string', 'min:1', 'max:100'],
            'content' => ['sometimes', 'string', 'min:1'],
            'date' => ['sometimes', 'date_format:Y-m-d'],
        ]);

        $reading = Reading::find($data['id']);

        if (! $reading) {
            return Response::error("Reading {$data['id']} not found.");
        }

        $changes = collect($data)->only(['title', 'content', 'date'])->all();

        if (isset($data['category'])) {
            $category = $this->categoryOrError($data['category']);
            if ($category instanceof Response) {
                return $category;
            }
            $changes['category_id'] = $category->id;
        }

        $reading->update($changes);

        return Response::json(['updated' => true, 'reading' => $reading->fresh('category')->toMcpArray(false)]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->required()->description('Reading id.'),
            'title' => $schema->string()->max(255),
            'category' => $schema->string()->max(100)->description('Name of an existing category.'),
            'content' => $schema->string()->description('Body in Markdown.'),
            'date' => $schema->string()->format('date')->description('YYYY-MM-DD.'),
        ];
    }
}
