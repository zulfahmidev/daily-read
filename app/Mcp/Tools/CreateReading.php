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

#[Name('create_reading')]
#[Description('Create a new reading in an existing category (see list_categories; create_category adds one). Content is Markdown; do not repeat the title as a heading. Date defaults to today.')]
class CreateReading extends Tool
{
    use ResolvesCategories;

    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'content' => ['required', 'string'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $category = $this->categoryOrError($data['category']);
        if ($category instanceof Response) {
            return $category;
        }

        $reading = Reading::create([
            'title' => trim($data['title']),
            'category_id' => $category->id,
            'content' => $data['content'],
            'date' => $data['date'] ?? now()->toDateString(),
        ]);

        return Response::json(['created' => true, 'reading' => $reading->fresh('category')->toMcpArray(false)]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->required()->max(255)->description('Reading title.'),
            'category' => $schema->string()->required()->max(100)->description('Name of an existing category.'),
            'content' => $schema->string()->required()->description('Body in Markdown.'),
            'date' => $schema->string()->format('date')->description('Publication date YYYY-MM-DD (default: today).'),
        ];
    }
}
