<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Reading extends Model
{
    /** @use HasFactory<\Database\Factories\ReadingFactory> */
    use HasFactory;

    public const WORDS_PER_MINUTE = 200;

    protected $fillable = ['date', 'title', 'category', 'content', 'liked'];

    protected $attributes = ['liked' => false];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'liked' => 'boolean',
        ];
    }

    /** Estimated reading time in whole minutes (minimum 1). */
    protected function readingTime(): Attribute
    {
        return Attribute::get(function (): int {
            $words = str_word_count(strip_tags((string) $this->content));

            return max(1, (int) ceil($words / self::WORDS_PER_MINUTE));
        });
    }

    /** Plain-text excerpt of the Markdown content. */
    public function excerpt(int $limit = 180): string
    {
        $text = (string) $this->content;
        $text = preg_replace('/!\[[^\]]*\]\([^)]*\)/', ' ', $text);           // images
        $text = preg_replace('/\[([^\]]*)\]\([^)]*\)/', '$1', $text);          // links -> text
        $text = preg_replace('/^\s{0,3}(#{1,6}|>+|[-*+]|\d+[.)])\s+/m', '', $text); // block markers
        $text = preg_replace('/(\*\*|__|\*|`+|~~)/', '', $text);                 // inline markers
        $text = trim(preg_replace('/\s+/', ' ', strip_tags($text)));

        return Str::limit($text, $limit);
    }

    /** Case-insensitive title search; % and _ are matched literally. Blank = no filter. */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($term));

        return $query->whereRaw("LOWER(title) LIKE ? ESCAPE '\\'", ['%'.$escaped.'%']);
    }

    public function toMcpArray(bool $withContent = true): array
    {
        $data = [
            'id' => $this->id,
            'date' => $this->date?->format('Y-m-d'),
            'title' => $this->title,
            'category' => $this->category,
            'liked' => (bool) $this->liked,
            'reading_time_minutes' => $this->reading_time,
        ];

        if ($withContent) {
            $data['content'] = $this->content;
        } else {
            $data['excerpt'] = $this->excerpt();
        }

        $data['created_at'] = $this->created_at?->toIso8601String();
        $data['updated_at'] = $this->updated_at?->toIso8601String();

        return $data;
    }
}
