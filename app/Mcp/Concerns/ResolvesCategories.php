<?php

namespace App\Mcp\Concerns;

use App\Models\Category;
use Laravel\Mcp\Response;

trait ResolvesCategories
{
    /** The category with this name (case-insensitive), or an error Response that lists the available ones. */
    protected function categoryOrError(string $name): Category|Response
    {
        if ($category = Category::findByName($name)) {
            return $category;
        }

        $available = Category::orderBy('name')->pluck('name')->implode(', ');

        return Response::error(
            "Category \"{$name}\" does not exist. Use one of: ".($available ?: '(none yet)')
            .'. To add a new one, call create_category first.'
        );
    }
}
