<?php

namespace App\Mcp\Tools;

use App\Models\Reading;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('update_reading')]
#[Description('Update a reading. Only the fields you pass are changed. Do not change "liked" unless the owner asks.')]
#[IsIdempotent]
class UpdateReading extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate([
            'id' => ['required', 'integer'],
            'title' => ['sometimes', 'string', 'min:1', 'max:255'],
            'category' => ['sometimes', 'string', 'min:1', 'max:100'],
            'content' => ['sometimes', 'string', 'min:1'],
            'date' => ['sometimes', 'date_format:Y-m-d'],
            'liked' => ['sometimes', 'boolean'],
        ]);

        $reading = Reading::find($data['id']);

        if (! $reading) {
            return Response::error("Reading {$data['id']} not found.");
        }

        $reading->update(collect($data)->except('id')->all());

        return Response::json(['updated' => true, 'reading' => $reading->fresh()->toMcpArray(false)]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->required()->description('Reading id.'),
            'title' => $schema->string()->max(255),
            'category' => $schema->string()->max(100),
            'content' => $schema->string()->description('Body in Markdown.'),
            'date' => $schema->string()->format('date')->description('YYYY-MM-DD.'),
            'liked' => $schema->boolean(),
        ];
    }
}
