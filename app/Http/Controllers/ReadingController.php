<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Reading;
use App\Models\ReadingState;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReadingController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $search = trim((string) $request->string('search'));
        $status = in_array($request->query('status'), Reading::STATUSES, true) ? $request->query('status') : 'all';
        $categoryId = $request->integer('category') ?: null;

        $readings = Reading::query()
            ->with('category')
            ->withUserState($user)
            ->search($search)
            ->status($user, $status)
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->orderByDesc('date')->orderByDesc('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Reading $r) => [
                'id' => $r->id,
                'date' => $r->date->format('Y-m-d'),
                'title' => $r->title,
                'category' => $r->category?->name,
                'excerpt' => $r->excerpt(),
                'reading_time' => $r->reading_time,
                'liked' => (bool) $r->is_liked,
                'read' => $r->user_read_at !== null,
            ]);

        return Inertia::render('readings/index', [
            'readings' => $readings,
            'categories' => Category::whereHas('readings')->orderBy('name')->get(['id', 'name']),
            'filters' => ['search' => $search, 'category' => $categoryId, 'status' => $status],
        ]);
    }

    public function show(Request $request, Reading $reading): Response
    {
        $reading = Reading::with('category')->withUserState($request->user())->findOrFail($reading->id);

        return Inertia::render('readings/show', [
            'reading' => [
                'id' => $reading->id,
                'date' => $reading->date->format('Y-m-d'),
                'title' => $reading->title,
                'category' => $reading->category?->name,
                'content' => $reading->content,
                'reading_time' => $reading->reading_time,
                'liked' => (bool) $reading->is_liked,
                'read' => $reading->user_read_at !== null,
            ],
        ]);
    }

    /** Sets (not flips) the current user's like, so a stale page can never undo it. */
    public function like(Request $request, Reading $reading): RedirectResponse
    {
        $data = $request->validate(['liked' => ['required', 'boolean']]);

        $this->state($request, $reading)->fill(['liked' => (bool) $data['liked']])->save();

        return back();
    }

    /** Marks the reading read (keeping the first read time) or unread for the current user. */
    public function read(Request $request, Reading $reading): RedirectResponse
    {
        $data = $request->validate(['read' => ['required', 'boolean']]);
        $state = $this->state($request, $reading);

        $state->read_at = $data['read'] ? ($state->read_at ?? now()) : null;
        $state->save();

        return back();
    }

    private function state(Request $request, Reading $reading): ReadingState
    {
        // createOrFirst survives a concurrent insert (e.g. auto-mark-read racing a like).
        return ReadingState::createOrFirst(['user_id' => $request->user()->id, 'reading_id' => $reading->id]);
    }
}
