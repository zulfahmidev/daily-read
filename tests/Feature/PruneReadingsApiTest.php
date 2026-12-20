<?php

namespace Tests\Feature;

use App\Models\Reading;
use App\Models\ReadingState;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PruneReadingsApiTest extends TestCase
{
    use RefreshDatabase;

    private array $auth = ['Authorization' => 'Bearer test-token-123'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['mcp.token' => 'test-token-123', 'readings.retention_days' => 90, 'readings.prune_keep_liked' => true]);
        $this->travelTo('2026-12-20 10:00:00');
    }

    public function test_requires_the_token(): void
    {
        $this->postJson('/api/readings/prune')->assertUnauthorized();
        $this->postJson('/api/readings/prune', [], ['Authorization' => 'Bearer wrong'])->assertUnauthorized();
    }

    public function test_deletes_readings_older_than_retention_and_keeps_liked_ones(): void
    {
        $old = Reading::factory()->create(['date' => '2026-09-20']);        // 91 days old
        $edge = Reading::factory()->create(['date' => '2026-09-21']);       // exactly 90 days old: kept
        $recent = Reading::factory()->create(['date' => '2026-12-19']);
        $oldLiked = Reading::factory()->create(['date' => '2026-01-01']);
        $oldReadOnly = Reading::factory()->create(['date' => '2026-01-02']);
        $user = User::factory()->create();
        ReadingState::create(['user_id' => $user->id, 'reading_id' => $oldLiked->id, 'liked' => true]);
        ReadingState::create(['user_id' => $user->id, 'reading_id' => $oldReadOnly->id, 'read_at' => now()]);

        $this->postJson('/api/readings/prune', [], $this->auth)
            ->assertOk()
            ->assertExactJson([
                'deleted' => 2,
                'retention_days' => 90,
                'cutoff_date' => '2026-09-21',
                'kept_liked' => true,
            ]);

        $this->assertEqualsCanonicalizing([$edge->id, $recent->id, $oldLiked->id], Reading::pluck('id')->all());
        $this->assertSame(1, ReadingState::count()); // the read-only state of the deleted reading is gone too
    }

    public function test_can_delete_liked_readings_too(): void
    {
        config(['readings.prune_keep_liked' => false]);
        $oldLiked = Reading::factory()->create(['date' => '2026-01-01']);
        ReadingState::create(['user_id' => User::factory()->create()->id, 'reading_id' => $oldLiked->id, 'liked' => true]);

        $this->postJson('/api/readings/prune', [], $this->auth)->assertOk()->assertJsonPath('deleted', 1);

        $this->assertSame(0, Reading::count());
        $this->assertSame(0, ReadingState::count());
    }

    public function test_refuses_when_retention_is_not_configured(): void
    {
        config(['readings.retention_days' => null]);
        Reading::factory()->create(['date' => '2020-01-01']);

        $this->postJson('/api/readings/prune', [], $this->auth)
            ->assertStatus(422)
            ->assertJsonPath('message', 'READING_RETENTION_DAYS is not set; nothing was deleted.');

        $this->assertSame(1, Reading::count());
    }

    public function test_rejects_non_positive_retention(): void
    {
        config(['readings.retention_days' => 0]);
        Reading::factory()->create(['date' => '2026-12-20']);

        $this->postJson('/api/readings/prune', [], $this->auth)->assertStatus(422);

        $this->assertSame(1, Reading::count());
    }
}
