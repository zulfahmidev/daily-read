<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the MCP endpoint with a static secret token, given either as
 * "Authorization: Bearer <token>" or as the {token} route segment.
 */
class McpToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('mcp.token');
        $given = (string) ($request->route('token') ?? $request->bearerToken() ?? '');

        if ($expected === '' || $given === '' || ! hash_equals($expected, $given)) {
            return response()->json([
                'jsonrpc' => '2.0',
                'error' => ['code' => -32001, 'message' => 'Unauthorized'],
            ], 401);
        }

        return $next($request);
    }
}
