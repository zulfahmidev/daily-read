<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Reading;
use App\Models\ReadingState;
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
        $this->post("/readings/{$reading->id}/like", ['liked' => true])->assertRedirect('/login');
        $this->post("/readings/{$reading->id}/read", ['read' => true])->assertRedirect('/login');
    }

    public function test_index_lists_newest_first_with_card_fields_and_categories(): void
    {
        $science = Category::factory()->create(['name' => 'Science']);
        Reading::factory()->create(['title' => 'Older', 'date' => '2026-12-01']);
        Reading::factory()->for($science)->create(['title' => 'Newer', 'date' => '2026-12-19', 'content' => trim(str_repeat('w ', 450))]);

        $this->actingAs($this->user)->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('readings/index')
                ->where('filters', ['search' => '', 'category' => null, 'status' => 'all'])
                ->has('readings.data', 2)
                ->where('readings.data.0.title', 'Newer')
                ->where('readings.data.0.date', '2026-12-19')
                ->where('readings.data.0.category', 'Science')
                ->where('readings.data.0.reading_time', 3)
                ->where('readings.data.0.liked', false)
                ->where('readings.data.0.read', false)
                ->has('readings.data.0.excerpt')
                ->missing('readings.data.0.content')
                ->has('categories', 2)
                ->where('categories', fn ($c) => collect($c)->pluck('name')->contains('Science'))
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

    public function test_index_filters_by_category(): void
    {
        $news = Category::factory()->create();
        Reading::factory()->for($news)->create(['title' => 'In news']);
        Reading::factory()->create(['title' => 'Elsewhere']);

        $this->actingAs($this->user)->get("/?category={$news->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.category', $news->id)
                ->has('readings.data', 1)
                ->where('readings.data.0.title', 'In news')
            );
    }

    public function test_index_filters_by_status_for_the_current_user_only(): void
    {
        $read = Reading::factory()->create(['title' => 'Read it']);
        $liked = Reading::factory()->create(['title' => 'Liked it']);
        Reading::factory()->create(['title' => 'Untouched']);
        ReadingState::create(['user_id' => $this->user->id, 'reading_id' => $read->id, 'read_at' => now()]);
        ReadingState::create(['user_id' => $this->user->id, 'reading_id' => $liked->id, 'liked' => true]);

        $titles = fn (string $status, User $user) => collect(
            $this->actingAs($user)->get("/?status={$status}")->viewData('page')['props']['readings']['data']
        )->pluck('title')->sort()->values()->all();

        $this->assertSame(['Read it'], $titles('read', $this->user));
        $this->assertSame(['Liked it', 'Untouched'], $titles('unread', $this->user));
        $this->assertSame(['Liked it'], $titles('liked', $this->user));

        $other = User::factory()->create();
        $this->assertSame([], $titles('read', $other));
        $this->assertSame(['Liked it', 'Read it', 'Untouched'], $titles('unread', $other));
    }

    public function test_unknown_status_falls_back_to_all(): void
    {
        Reading::factory()->count(2)->create();

        $this->actingAs($this->user)->get('/?status=bogus')
            ->assertInertia(fn (Assert $page) => $page->where('filters.status', 'all')->has('readings.data', 2));
    }

    public function test_index_paginates_by_12(): void
    {
        Reading::factory()->count(13)->create();

        $this->actingAs($this->user)->get('/')
            ->assertInertia(fn (Assert $page) => $page->has('readings.data', 12)->where('readings.last_page', 2));
    }

    public function test_show_returns_full_reading_with_my_state(): void
    {
        $reading = Reading::factory()->for(Category::factory()->state(['name' => 'Ideas']))->create(['title' => 'Deep Work', 'content' => '# Hi']);
        ReadingState::create(['user_id' => $this->user->id, 'reading_id' => $reading->id, 'liked' => true, 'read_at' => now()]);

        $this->actingAs($this->user)->get("/readings/{$reading->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('readings/show')
                ->where('reading.id', $reading->id)
                ->where('reading.title', 'Deep Work')
                ->where('reading.category', 'Ideas')
                ->where('reading.content', '# Hi')
                ->where('reading.reading_time', 1)
                ->where('reading.liked', true)
                ->where('reading.read', true)
            );

        $this->actingAs(User::factory()->create())->get("/readings/{$reading->id}")
            ->assertInertia(fn (Assert $page) => $page->where('reading.liked', false)->where('reading.read', false));
    }

    public function test_show_unknown_reading_is_404(): void
    {
        $this->actingAs($this->user)->get('/readings/999')->assertNotFound();
    }

    public function test_like_sets_the_given_value_idempotently_per_user(): void
    {
        $reading = Reading::factory()->create();

        $this->actingAs($this->user)->from("/readings/{$reading->id}")
            ->post("/readings/{$reading->id}/like", ['liked' => true])
            ->assertRedirect("/readings/{$reading->id}");
        $this->actingAs($this->user)->post("/readings/{$reading->id}/like", ['liked' => true]);

        $this->assertSame(1, ReadingState::count());
        $this->assertTrue(ReadingState::sole()->liked);

        $other = User::factory()->create();
        $this->actingAs($other)->post("/readings/{$reading->id}/like", ['liked' => false]);
        $this->assertTrue(ReadingState::where('user_id', $this->user->id)->sole()->liked);

        $this->actingAs($this->user)->post("/readings/{$reading->id}/like", ['liked' => false]);
        $this->assertFalse(ReadingState::where('user_id', $this->user->id)->sole()->liked);
    }

    public function test_like_requires_a_boolean(): void
    {
        $reading = Reading::factory()->create();

        $this->actingAs($this->user)->post("/readings/{$reading->id}/like", [])->assertSessionHasErrors('liked');
        $this->assertSame(0, ReadingState::count());
    }

    public function test_read_marks_and_unmarks(): void
    {
        $reading = Reading::factory()->create();
        $this->travelTo('2026-12-20 09:00:00');

        $this->actingAs($this->user)->post("/readings/{$reading->id}/read", ['read' => true])->assertRedirect();
        $this->assertSame('2026-12-20 09:00:00', ReadingState::sole()->read_at->format('Y-m-d H:i:s'));

        // Marking read again keeps the first read time.
        $this->travelTo('2026-12-21 09:00:00');
        $this->actingAs($this->user)->post("/readings/{$reading->id}/read", ['read' => true]);
        $this->assertSame('2026-12-20 09:00:00', ReadingState::sole()->read_at->format('Y-m-d H:i:s'));

        $this->actingAs($this->user)->post("/readings/{$reading->id}/read", ['read' => false]);
        $this->assertNull(ReadingState::sole()->read_at);

        $this->actingAs($this->user)->post("/readings/{$reading->id}/read", [])->assertSessionHasErrors('read');
    }
}
