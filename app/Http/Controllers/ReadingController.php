<?php

namespace App\Http\Controllers;

use App\Models\Reading;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReadingController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $readings = Reading::query()
            ->search($search)
            ->orderByDesc('date')->orderByDesc('id')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Reading $r) => [
                'id' => $r->id,
                'date' => $r->date->format('Y-m-d'),
                'title' => $r->title,
                'category' => $r->category,
                'excerpt' => $r->excerpt(),
                'reading_time' => $r->reading_time,
                'liked' => $r->liked,
            ]);

        return Inertia::render('readings/index', [
            'readings' => $readings,
            'filters' => ['search' => $search],
        ]);
    }

    public function show(Reading $reading): Response
    {
        return Inertia::render('readings/show', [
            'reading' => [
                'id' => $reading->id,
                'date' => $reading->date->format('Y-m-d'),
                'title' => $reading->title,
                'category' => $reading->category,
                'content' => $reading->content,
                'reading_time' => $reading->reading_time,
                'liked' => $reading->liked,
            ],
        ]);
    }

    /** Sets (not flips) the like, so a stale page can never undo the owner's choice. */
    public function like(Request $request, Reading $reading): RedirectResponse
    {
        $data = $request->validate(['liked' => ['required', 'boolean']]);

        $reading->update(['liked' => (bool) $data['liked']]);

        return back();
    }
}
