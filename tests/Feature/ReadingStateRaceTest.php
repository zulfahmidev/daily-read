<?php

namespace Tests\Feature;

use App\Models\Reading;
use App\Models\ReadingState;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** No wrapping transaction here, so the simulated concurrent insert behaves like another request. */
class ReadingStateRaceTest extends TestCase
{
    use DatabaseMigrations;

    public function test_concurrent_first_state_write_does_not_fail(): void
    {
        $user = User::factory()->create();
        $reading = Reading::factory()->create();

        // Another request (e.g. auto-mark-read) inserts the row right before ours.
        $done = false;
        ReadingState::creating(function () use (&$done, $user, $reading) {
            if (! $done) {
                $done = true;
                DB::table('reading_user')->insert([
                    'user_id' => $user->id, 'reading_id' => $reading->id, 'liked' => false, 'read_at' => now(),
                ]);
            }
        });

        $this->actingAs($user)->post("/readings/{$reading->id}/like", ['liked' => true])->assertRedirect();

        $state = ReadingState::sole();
        $this->assertTrue($state->liked);
        $this->assertNotNull($state->read_at);
    }
}
