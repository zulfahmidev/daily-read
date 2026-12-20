<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Reading extends Model
{
    /** @use HasFactory<\Database\Factories\ReadingFactory> */
    use HasFactory;

    public const WORDS_PER_MINUTE = 200;

    public const STATUSES = ['all', 'unread', 'read', 'liked'];

    protected $fillable = ['date', 'title', 'category_id', 'content'];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** Per-user like / read rows. */
    public function states(): HasMany
    {
        return $this->hasMany(ReadingState::class);
    }

    /** Adds aggregate `like_count` and `read_count` across all users. */
    public function scopeWithStats(Builder $query): Builder
    {
        return $query->withCount([
            'states as like_count' => fn ($q) => $q->where('liked', true),
            'states as read_count' => fn ($q) => $q->whereNotNull('read_at'),
        ]);
    }

    /** Adds `is_liked` and `user_read_at` for one user. */
    public function scopeWithUserState(Builder $query, User $user): Builder
    {
        if (is_null($query->getQuery()->columns)) {
            $query->select('readings.*');
        }

        $state = fn (string $column) => ReadingState::query()
            ->select($column)
            ->whereColumn('reading_user.reading_id', 'readings.id')
            ->where('reading_user.user_id', $user->getKey())
            ->limit(1);

        return $query->addSelect([
            'is_liked' => $state('liked'),
            'user_read_at' => $state('read_at'),
        ]);
    }

    /** Filter by one user's status: all | unread | read | liked. */
    public function scopeStatus(Builder $query, User $user, ?string $status): Builder
    {
        $mine = fn ($q) => $q->where('user_id', $user->getKey());

        return match ($status) {
            'read' => $query->whereHas('states', fn ($q) => $mine($q)->whereNotNull('read_at')),
            'unread' => $query->whereDoesntHave('states', fn ($q) => $mine($q)->whereNotNull('read_at')),
            'liked' => $query->whereHas('states', fn ($q) => $mine($q)->where('liked', true)),
            default => $query,
        };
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
            'category' => $this->category?->name,
            'like_count' => (int) ($this->like_count ?? $this->states()->where('liked', true)->count()),
            'read_count' => (int) ($this->read_count ?? $this->states()->whereNotNull('read_at')->count()),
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
