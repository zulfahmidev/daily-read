<?php

namespace Tests\Feature;

use App\Models\Reading;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReadingPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_pages_require_login(): void
    {
        $reading = Reading::factory()->create();

        $this->get('/')->assertRedirect('/login');
        $this->get("/readings/{$reading->id}")->assertRedirect('/login');
        $this->post("/readings/{$reading->id}/like")->assertRedirect('/login');
    }

    public function test_index_lists_newest_first_with_card_fields(): void
    {
        Reading::factory()->create(['title' => 'Older', 'date' => '2026-12-01']);
        Reading::factory()->create(['title' => 'Newer', 'date' => '2026-12-19', 'content' => trim(str_repeat('w ', 450))]);

        $this->actingAs($this->user)->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('readings/index')
                ->where('filters.search', '')
                ->has('readings.data', 2)
                ->where('readings.data.0.title', 'Newer')
                ->where('readings.data.0.date', '2026-12-19')
                ->where('readings.data.0.reading_time', 3)
                ->where('readings.data.0.liked', false)
                ->has('readings.data.0.excerpt')
                ->has('readings.data.0.category')
                ->missing('readings.data.0.content')
            );
    }

    public function test_index_searches_by_title(): void
    {
        Reading::factory()->create(['title' => 'On Patience']);
        Reading::factory()->create(['title' => 'Black Holes']);

        $this->actingAs($this->user)->get('/?search=patience')
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.search', 'patience')
                ->has('readings.data', 1)
                ->where('readings.data.0.title', 'On Patience')
            );
    }

    public function test_index_paginates_by_12(): void
    {
        Reading::factory()->count(13)->create();

        $this->actingAs($this->user)->get('/')
            ->assertInertia(fn (Assert $page) => $page->has('readings.data', 12)->where('readings.last_page', 2));
    }

    public function test_show_returns_full_reading(): void
    {
        $reading = Reading::factory()->create(['title' => 'Deep Work', 'content' => '# Hi']);

        $this->actingAs($this->user)->get("/readings/{$reading->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('readings/show')
                ->where('reading.id', $reading->id)
                ->where('reading.title', 'Deep Work')
                ->where('reading.content', '# Hi')
                ->where('reading.reading_time', 1)
                ->where('reading.liked', false)
            );
    }

    public function test_show_unknown_reading_is_404(): void
    {
        $this->actingAs($this->user)->get('/readings/999')->assertNotFound();
    }

    public function test_like_sets_the_given_value_idempotently(): void
    {
        $reading = Reading::factory()->create();

        $this->actingAs($this->user)->from("/readings/{$reading->id}")
            ->post("/readings/{$reading->id}/like", ['liked' => true])
            ->assertRedirect("/readings/{$reading->id}");
        $this->assertTrue($reading->fresh()->liked);

        // A repeated "like" (e.g. from a stale page) must not undo it.
        $this->actingAs($this->user)->post("/readings/{$reading->id}/like", ['liked' => true]);
        $this->assertTrue($reading->fresh()->liked);

        $this->actingAs($this->user)->post("/readings/{$reading->id}/like", ['liked' => false]);
        $this->assertFalse($reading->fresh()->liked);
    }

    public function test_like_requires_a_boolean(): void
    {
        $reading = Reading::factory()->create();

        $this->actingAs($this->user)->post("/readings/{$reading->id}/like", [])->assertSessionHasErrors('liked');
        $this->assertFalse($reading->fresh()->liked);
    }
}
