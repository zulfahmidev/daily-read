<?php

namespace App\Mcp\Tools;

use App\Models\Reading;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('delete_reading')]
#[Description('Permanently delete a reading by id.')]
#[IsDestructive]
class DeleteReading extends Tool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate(['id' => ['required', 'integer']]);

        $reading = Reading::find($data['id']);

        if (! $reading) {
            return Response::error("Reading {$data['id']} not found.");
        }

        $reading->delete();

        return Response::json(['deleted' => true, 'id' => $data['id']]);
    }

    public function schema(JsonSchema $schema): array
    {
        return ['id' => $schema->integer()->required()->description('Reading id.')];
    }
}
