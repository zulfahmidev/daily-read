<?php

use App\Http\Middleware\McpToken;
use App\Mcp\Servers\DailyReadServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp', DailyReadServer::class)->middleware([McpToken::class, 'throttle:120,1']);
Mcp::web('/mcp/{token}', DailyReadServer::class)->middleware([McpToken::class, 'throttle:120,1']);
