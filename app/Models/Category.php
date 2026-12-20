<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    /** @use HasFactory<\Database\Factories\CategoryFactory> */
    use HasFactory;

    protected $fillable = ['name', 'description'];

    public function readings(): HasMany
    {
        return $this->hasMany(Reading::class);
    }

    /** Case-insensitive, whitespace-tolerant lookup. */
    public static function findByName(?string $name): ?self
    {
        $name = mb_strtolower(trim((string) $name));

        return $name === '' ? null : static::whereRaw('LOWER(name) = ?', [$name])->first();
    }
}
