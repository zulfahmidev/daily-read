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

#[Name('get_reading')]
#[Description('Get one reading by id, including its full Markdown content, like_count and read_count.')]
#[IsReadOnly]
class GetReading extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate(['id' => ['required', 'integer']]);

        $reading = Reading::with('category')->withStats()->find($data['id']);

        return $reading
            ? Response::json($reading->toMcpArray())
            : Response::error("Reading {$data['id']} not found.");
    }

    public function schema(JsonSchema $schema): array
    {
        return ['id' => $schema->integer()->required()->description('Reading id.')];
    }
}
