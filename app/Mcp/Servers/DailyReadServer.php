<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\CreateReading;
use App\Mcp\Tools\DeleteReading;
use App\Mcp\Tools\GetReading;
use App\Mcp\Tools\ListCategories;
use App\Mcp\Tools\ListReadings;
use App\Mcp\Tools\UpdateReading;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Daily Read')]
#[Version('1.0.0')]
#[Instructions(<<<'TXT'
Daily Read is the owner's personal reading app. You write the daily readings; the owner reads them in the app.

Each reading has: date (YYYY-MM-DD), title, category, content (Markdown), and liked (boolean).
- `liked: true` is set by the owner in the app and is the signal of what they enjoy. Before writing a new reading, call `list_readings` with `liked: true` (and `list_categories`) to learn the owner's taste, and check recent titles to avoid repeating topics.
- Write content in Markdown (headings, lists, quotes, emphasis). Do not include the title as a top-level heading; the app shows it already. Raw HTML is not rendered.
- Keep category names consistent: reuse existing categories from `list_categories` when they fit.
- Do not change `liked` unless the owner explicitly asks.
TXT)]
class DailyReadServer extends Server
{
    protected array $tools = [
        ListReadings::class,
        GetReading::class,
        CreateReading::class,
        UpdateReading::class,
        DeleteReading::class,
        ListCategories::class,
    ];
}
