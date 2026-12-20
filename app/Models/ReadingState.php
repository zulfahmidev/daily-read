<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One user's like / read state for one reading (table: reading_user). */
class ReadingState extends Model
{
    protected $table = 'reading_user';

    protected $fillable = ['user_id', 'reading_id', 'liked', 'read_at'];

    protected $attributes = ['liked' => false];

    protected function casts(): array
    {
        return ['liked' => 'boolean', 'read_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reading(): BelongsTo
    {
        return $this->belongsTo(Reading::class);
    }
}
