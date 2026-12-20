<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reading;
use Illuminate\Http\JsonResponse;

/** Deletes readings older than READING_RETENTION_DAYS (by their date). Meant for an external cron job. */
class PruneReadingsController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $days = config('readings.retention_days');

        if ($days === null || $days === '') {
            return response()->json(['message' => 'READING_RETENTION_DAYS is not set; nothing was deleted.'], 422);
        }

        if (! is_numeric($days) || (int) $days < 1) {
            return response()->json(['message' => 'READING_RETENTION_DAYS must be a whole number of at least 1; nothing was deleted.'], 422);
        }

        $days = (int) $days;
        $keepLiked = (bool) config('readings.prune_keep_liked');
        $cutoff = now()->subDays($days)->toDateString();

        // Per-user like/read rows are removed by the reading_user foreign key cascade.
        $deleted = Reading::query()
            ->whereDate('date', '<', $cutoff)
            ->when($keepLiked, fn ($q) => $q->whereDoesntHave('states', fn ($s) => $s->where('liked', true)))
            ->delete();

        return response()->json([
            'deleted' => $deleted,
            'retention_days' => $days,
            'cutoff_date' => $cutoff,
            'kept_liked' => $keepLiked,
        ]);
    }
}
