<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\CreateCategory;
use App\Mcp\Tools\CreateReading;
use App\Mcp\Tools\DeleteCategory;
use App\Mcp\Tools\DeleteReading;
use App\Mcp\Tools\GetReading;
use App\Mcp\Tools\ListCategories;
use App\Mcp\Tools\ListReadings;
use App\Mcp\Tools\UpdateCategory;
use App\Mcp\Tools\UpdateReading;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Daily Read')]
#[Version('1.0.0')]
#[Instructions(<<<'TXT'
Daily Read is a reading app. You (the AI) write the readings; many readers read the same feed. Each reader can like readings and mark them read.

Readings: date (YYYY-MM-DD), title, category, content (Markdown). Each reading reports like_count and read_count across all readers.
Categories: name + description. The description is the owner's guidance for what to write in that category; follow it.

Before writing a new reading:
1. Call `list_categories` to see categories, their descriptions, and which ones get the most likes and reads.
2. Call `list_readings` with `sort: "most_liked"` (and/or `liked: true`) to learn what readers enjoy, and `list_readings` for recent dates to avoid repeating topics.
3. Call `create_reading` with an existing category. Unknown categories are rejected; use `create_category` only when the owner asks for a new category.

Write content in Markdown (headings, lists, quotes, emphasis). Do not repeat the title as a top-level heading. Raw HTML is not rendered.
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
        CreateCategory::class,
        UpdateCategory::class,
        DeleteCategory::class,
    ];
}
