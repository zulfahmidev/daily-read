<?php

namespace Tests\Feature;

use App\Models\Reading;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReadingModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_reading_time_is_words_divided_by_200_rounded_up(): void
    {
        $reading = Reading::factory()->make(['content' => trim(str_repeat('word ', 400))]);
        $this->assertSame(2, $reading->reading_time);

        $reading = Reading::factory()->make(['content' => trim(str_repeat('word ', 401))]);
        $this->assertSame(3, $reading->reading_time);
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
        $this->assertSame(3, Reading::search('   ')->count());
    }

    public function test_casts_and_mcp_array(): void
    {
        $reading = Reading::factory()->create([
            'date' => '2026-12-20',
            'title' => 'Hello',
            'category' => 'Philosophy',
            'content' => 'Some content',
            'liked' => 1,
        ]);
        $reading->refresh();

        $this->assertTrue($reading->liked);
        $full = $reading->toMcpArray();
        $this->assertSame('2026-12-20', $full['date']);
        $this->assertSame('Some content', $full['content']);
        $this->assertSame(1, $full['reading_time_minutes']);
        $this->assertTrue($full['liked']);

        $this->assertArrayNotHasKey('content', $reading->toMcpArray(false));
    }

    public function test_excerpt_strips_markdown_but_keeps_words_intact(): void
    {
        $reading = Reading::factory()->make([
            'content' => "## Heading\n\nIt is **rapid task-switching**, see [the study](https://x.test) and `code`.\n\n> A quote\n\n- item one\n1. item two\n\n![img](https://x.test/a.png)",
        ]);

        $this->assertSame(
            'Heading It is rapid task-switching, see the study and code. A quote item one item two',
            $reading->excerpt(),
        );
    }
}
