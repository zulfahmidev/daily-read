<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Reading;
use App\Models\ReadingState;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReadingModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_reading_time_is_words_divided_by_200_rounded_up(): void
    {
        $this->assertSame(2, Reading::factory()->make(['content' => trim(str_repeat('word ', 400))])->reading_time);
        $this->assertSame(3, Reading::factory()->make(['content' => trim(str_repeat('word ', 401))])->reading_time);
    }

    public function test_reading_time_is_at_least_one_minute(): void
    {
        $this->assertSame(1, Reading::factory()->make(['content' => 'just ten words here'])->reading_time);
        $this->assertSame(1, Reading::factory()->make(['content' => ''])->reading_time);
    }

    public function test_search_matches_title_case_insensitively(): void
    {
        Reading::factory()->create(['title' => 'The Art of Focus']);
        Reading::factory()->create(['title' => 'Stoicism 101']);

        $this->assertSame(['The Art of Focus'], Reading::search('art of')->pluck('title')->all());
    }

    public function test_search_treats_wildcards_literally(): void
    {
        Reading::factory()->create(['title' => 'Save 50% more time']);
        Reading::factory()->create(['title' => 'Save 500 dollars']);
        Reading::factory()->create(['title' => 'snake_case names']);
        Reading::factory()->create(['title' => 'snakeXcase names']);

        $this->assertSame(['Save 50% more time'], Reading::search('50%')->pluck('title')->all());
        $this->assertSame(['snake_case names'], Reading::search('snake_case')->pluck('title')->all());
    }

    public function test_empty_search_does_not_filter(): void
    {
        Reading::factory()->count(3)->create();

        $this->assertSame(3, Reading::search('')->count());
        $this->assertSame(3, Reading::search(null)->count());
    }

    public function test_excerpt_strips_markdown_but_keeps_words_intact(): void
    {
        $reading = Reading::factory()->make([
            'content' => "## Heading\n\nIt is **rapid task-switching**, see [the study](https://x.test) and `code`.\n\n> A quote\n\n- item one\n1. item two\n\n![img](https://x.test/a.png)",
        ]);

        $this->assertSame('Heading It is rapid task-switching, see the study and code. A quote item one item two', $reading->excerpt());
    }

    public function test_category_lookup_by_name_is_case_insensitive(): void
    {
        $news = Category::factory()->create(['name' => 'News']);

        $this->assertTrue($news->is(Category::findByName('news')));
        $this->assertTrue($news->is(Category::findByName('  NEWS ')));
        $this->assertNull(Category::findByName('Sports'));
    }

    public function test_with_stats_counts_likes_and_reads_across_users(): void
    {
        $reading = Reading::factory()->create();
        [$a, $b, $c] = User::factory()->count(3)->create();
        ReadingState::create(['user_id' => $a->id, 'reading_id' => $reading->id, 'liked' => true, 'read_at' => now()]);
        ReadingState::create(['user_id' => $b->id, 'reading_id' => $reading->id, 'liked' => true]);
        ReadingState::create(['user_id' => $c->id, 'reading_id' => $reading->id, 'liked' => false, 'read_at' => now()]);

        $loaded = Reading::withStats()->find($reading->id);

        $this->assertSame(2, (int) $loaded->like_count);
        $this->assertSame(2, (int) $loaded->read_count);
    }

    public function test_user_state_is_isolated_per_user(): void
    {
        $reading = Reading::factory()->create();
        [$a, $b] = User::factory()->count(2)->create();
        ReadingState::create(['user_id' => $a->id, 'reading_id' => $reading->id, 'liked' => true, 'read_at' => now()]);

        $forA = Reading::withUserState($a)->find($reading->id);
        $forB = Reading::withUserState($b)->find($reading->id);

        $this->assertTrue((bool) $forA->is_liked);
        $this->assertNotNull($forA->user_read_at);
        $this->assertFalse((bool) $forB->is_liked);
        $this->assertNull($forB->user_read_at);
    }

    public function test_status_scope_filters_for_the_given_user(): void
    {
        [$read, $unread, $liked] = Reading::factory()->count(3)->create();
        [$user, $other] = User::factory()->count(2)->create();
        ReadingState::create(['user_id' => $user->id, 'reading_id' => $read->id, 'read_at' => now()]);
        ReadingState::create(['user_id' => $user->id, 'reading_id' => $liked->id, 'liked' => true]);
        ReadingState::create(['user_id' => $other->id, 'reading_id' => $unread->id, 'read_at' => now(), 'liked' => true]);

        $ids = fn (string $status, User $u) => Reading::status($u, $status)->orderBy('id')->pluck('id')->all();

        $this->assertSame([$read->id], $ids('read', $user));
        $this->assertSame([$unread->id, $liked->id], $ids('unread', $user));
        $this->assertSame([$liked->id], $ids('liked', $user));
        $this->assertSame([$read->id, $unread->id, $liked->id], $ids('all', $user));

        $newcomer = User::factory()->create();
        $this->assertCount(3, $ids('unread', $newcomer));
    }

    public function test_mcp_array_has_category_name_and_counts(): void
    {
        $reading = Reading::factory()->for(Category::factory()->state(['name' => 'Philosophy']))->create([
            'date' => '2026-12-20', 'title' => 'Hello', 'content' => 'Some content',
        ]);
        ReadingState::create(['user_id' => User::factory()->create()->id, 'reading_id' => $reading->id, 'liked' => true]);

        $full = Reading::withStats()->with('category')->find($reading->id)->toMcpArray();

        $this->assertSame('2026-12-20', $full['date']);
        $this->assertSame('Philosophy', $full['category']);
        $this->assertSame('Some content', $full['content']);
        $this->assertSame(1, $full['like_count']);
        $this->assertSame(0, $full['read_count']);
        $this->assertSame(1, $full['reading_time_minutes']);
        $this->assertArrayNotHasKey('liked', $full);
        $this->assertArrayNotHasKey('content', $reading->toMcpArray(false));
    }
}
