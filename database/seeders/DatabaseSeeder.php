<?php

namespace Database\Seeders;

use App\Models\Reading;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Demo content for local development only. */
    public function run(): void
    {
        \Illuminate\Support\Facades\Artisan::call('owner:sync');

        Reading::factory()->create([
            'date' => now()->toDateString(),
            'title' => 'The Quiet Power of Doing One Thing at a Time',
            'category' => 'Productivity',
            'content' => <<<'MD'
Most of us believe we are good at multitasking. The research says otherwise: what we call multitasking is really **rapid task-switching**, and every switch carries a cost.

## The switching tax

When you move from writing an email to checking a message, your brain has to unload one set of rules and load another. Psychologists call this *attention residue*: part of your mind stays stuck on the previous task.

> "To do two things at once is to do neither." — Publilius Syrus

## A simple practice

1. Pick **one** task for the next 25 minutes.
2. Close everything that isn't that task.
3. When your mind wanders, write the thought down and return.

It feels slow at first. Then, quietly, you notice you finish more—and remember more of what you did.
MD,
        ]);

        Reading::factory()->liked()->create(['date' => now()->subDay()->toDateString(), 'title' => 'Why Stoics Wrote Letters to Themselves', 'category' => 'Philosophy']);
        Reading::factory()->count(14)->sequence(fn ($s) => ['date' => now()->subDays($s->index + 2)->toDateString()])->create();
    }
}
