<?php

namespace Tests\Feature;

use App\Mcp\Servers\DailyReadServer;
use App\Mcp\Tools\CreateCategory;
use App\Mcp\Tools\CreateReading;
use App\Mcp\Tools\DeleteCategory;
use App\Mcp\Tools\DeleteReading;
use App\Mcp\Tools\GetReading;
use App\Mcp\Tools\ListCategories;
use App\Mcp\Tools\ListReadings;
use App\Mcp\Tools\UpdateCategory;
use App\Mcp\Tools\UpdateReading;
use App\Models\Category;
use App\Models\Reading;
use App\Models\ReadingState;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class McpTest extends TestCase
{
    use RefreshDatabase;

    private function initialize(): array
    {
        return [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
            'params' => [
                'protocolVersion' => '2025-06-18',
                'capabilities' => (object) [],
                'clientInfo' => ['name' => 'test', 'version' => '1.0'],
            ],
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['mcp.token' => 'test-token-123']);
    }

    private function like(Reading $reading, int $times = 1, bool $read = false): void
    {
        foreach (User::factory()->count($times)->create() as $user) {
            ReadingState::create(['user_id' => $user->id, 'reading_id' => $reading->id, 'liked' => true, 'read_at' => $read ? now() : null]);
        }
    }

    // --- Readings ------------------------------------------------------------

    public function test_create_then_get_reading(): void
    {
        Category::factory()->create(['name' => 'Philosophy']);

        DailyReadServer::tool(CreateReading::class, [
            'title' => 'Morning Stoicism',
            'category' => 'philosophy',
            'content' => "# Hello\n\nBody text.",
            'date' => '2026-12-20',
        ])->assertOk()->assertSee('Morning Stoicism');

        $reading = Reading::sole();
        $this->assertSame('2026-12-20', $reading->date->format('Y-m-d'));
        $this->assertSame('Philosophy', $reading->category->name);

        DailyReadServer::tool(GetReading::class, ['id' => $reading->id])
            ->assertOk()
            ->assertSee(['Morning Stoicism', 'Body text.', '"like_count":0', '"read_count":0']);
    }

    public function test_create_rejects_unknown_category_and_lists_available_ones(): void
    {
        Category::factory()->create(['name' => 'Science']);
        Category::factory()->create(['name' => 'History']);

        DailyReadServer::tool(CreateReading::class, ['title' => 'T', 'category' => 'News', 'content' => 'x'])
            ->assertHasErrors()
            ->assertSee(['News', 'create_category', 'History', 'Science']);

        $this->assertSame(0, Reading::count());
    }

    public function test_create_defaults_date_to_today(): void
    {
        Category::factory()->create(['name' => 'C']);
        $this->travelTo('2026-12-20 08:00:00');

        DailyReadServer::tool(CreateReading::class, ['title' => 'T', 'category' => 'C', 'content' => 'x'])->assertOk();

        $this->assertSame('2026-12-20', Reading::sole()->date->format('Y-m-d'));
    }

    public function test_create_rejects_invalid_input(): void
    {
        Category::factory()->create(['name' => 'C']);

        DailyReadServer::tool(CreateReading::class, [
            'title' => '', 'category' => 'C', 'content' => 'x', 'date' => 'not-a-date',
        ])->assertHasErrors();

        $this->assertSame(0, Reading::count());
    }

    public function test_get_unknown_reading_is_an_error(): void
    {
        DailyReadServer::tool(GetReading::class, ['id' => 999])->assertHasErrors();
    }

    public function test_list_liked_means_liked_by_at_least_one_user_and_omits_content(): void
    {
        $loved = Reading::factory()->create(['title' => 'Loved one', 'content' => str_repeat('intro ', 60).'SECRET BODY']);
        $this->like($loved, 2, read: true);
        Reading::factory()->create(['title' => 'Meh one']);

        DailyReadServer::tool(ListReadings::class, ['liked' => true])
            ->assertOk()
            ->assertSee(['Loved one', '"like_count":2', '"read_count":2'])
            ->assertDontSee('Meh one')
            ->assertDontSee('SECRET BODY');

        DailyReadServer::tool(ListReadings::class, ['liked' => false])
            ->assertOk()->assertSee('Meh one')->assertDontSee('Loved one');
    }

    public function test_list_filters_by_search_category_and_dates(): void
    {
        $science = Category::factory()->create(['name' => 'Science']);
        $history = Category::factory()->create(['name' => 'History']);
        Reading::factory()->for($science)->create(['title' => 'Alpha', 'date' => '2026-12-01']);
        Reading::factory()->for($history)->create(['title' => 'Beta', 'date' => '2026-12-10']);
        Reading::factory()->for($science)->create(['title' => 'Alphabet', 'date' => '2026-12-15']);

        DailyReadServer::tool(ListReadings::class, ['search' => 'alpha', 'date_from' => '2026-12-05'])
            ->assertOk()->assertSee('Alphabet')->assertDontSee('"Alpha"')->assertDontSee('Beta');

        DailyReadServer::tool(ListReadings::class, ['category' => 'history'])
            ->assertOk()->assertSee('Beta')->assertDontSee('Alpha');
    }

    public function test_list_can_sort_by_most_liked(): void
    {
        $few = Reading::factory()->create(['title' => 'Few likes', 'date' => '2026-12-19']);
        $many = Reading::factory()->create(['title' => 'Many likes', 'date' => '2026-12-01']);
        $this->like($few, 1);
        $this->like($many, 3);

        DailyReadServer::tool(ListReadings::class, ['sort' => 'most_liked', 'per_page' => 1])
            ->assertOk()->assertSee('Many likes')->assertDontSee('Few likes');

        DailyReadServer::tool(ListReadings::class, ['per_page' => 1])
            ->assertOk()->assertSee('Few likes')->assertDontSee('Many likes');
    }

    public function test_update_changes_fields_and_category(): void
    {
        Category::factory()->create(['name' => 'News']);
        $reading = Reading::factory()->create(['title' => 'Old']);

        DailyReadServer::tool(UpdateReading::class, ['id' => $reading->id, 'title' => 'New', 'category' => 'news'])
            ->assertOk()->assertSee('New');

        $reading->refresh();
        $this->assertSame('New', $reading->title);
        $this->assertSame('News', $reading->category->name);
    }

    public function test_update_rejects_unknown_category(): void
    {
        $reading = Reading::factory()->create();

        DailyReadServer::tool(UpdateReading::class, ['id' => $reading->id, 'category' => 'Nope'])->assertHasErrors();
    }

    public function test_delete_removes_reading(): void
    {
        $reading = Reading::factory()->create();

        DailyReadServer::tool(DeleteReading::class, ['id' => $reading->id])->assertOk();

        $this->assertSame(0, Reading::count());
    }

    // --- Categories ----------------------------------------------------------

    public function test_create_category(): void
    {
        DailyReadServer::tool(CreateCategory::class, ['name' => ' News ', 'description' => 'Short neutral tech news.'])
            ->assertOk()->assertSee('News');

        $this->assertSame('Short neutral tech news.', Category::findByName('news')->description);
        $this->assertSame('News', Category::sole()->name);
    }

    public function test_create_category_rejects_duplicates_case_insensitively(): void
    {
        Category::factory()->create(['name' => 'News']);

        DailyReadServer::tool(CreateCategory::class, ['name' => 'news'])->assertHasErrors();

        $this->assertSame(1, Category::count());
    }

    public function test_update_category_renames_and_changes_description(): void
    {
        $category = Category::factory()->create(['name' => 'Tech']);
        Category::factory()->create(['name' => 'Science']);

        DailyReadServer::tool(UpdateCategory::class, ['name' => 'tech', 'new_name' => 'Technology', 'description' => 'Gadgets'])
            ->assertOk();
        $this->assertSame(['Technology', 'Gadgets'], [$category->fresh()->name, $category->fresh()->description]);

        DailyReadServer::tool(UpdateCategory::class, ['name' => 'Technology', 'new_name' => 'science'])->assertHasErrors();
        DailyReadServer::tool(UpdateCategory::class, ['name' => 'Missing', 'description' => 'x'])->assertHasErrors();
    }

    public function test_delete_category_is_refused_while_it_has_readings(): void
    {
        $news = Category::factory()->create(['name' => 'News']);
        Reading::factory()->for($news)->count(2)->create();

        DailyReadServer::tool(DeleteCategory::class, ['name' => 'News'])->assertHasErrors()->assertSee('move_to');

        $this->assertSame(1, Category::count());
    }

    public function test_delete_category_can_move_readings_first(): void
    {
        $news = Category::factory()->create(['name' => 'News']);
        $general = Category::factory()->create(['name' => 'General']);
        Reading::factory()->for($news)->count(2)->create();
        Category::factory()->create(['name' => 'Empty']);

        DailyReadServer::tool(DeleteCategory::class, ['name' => 'news', 'move_to' => 'general'])->assertOk();
        DailyReadServer::tool(DeleteCategory::class, ['name' => 'Empty'])->assertOk();

        $this->assertSame(['General'], Category::pluck('name')->all());
        $this->assertSame(2, $general->readings()->count());
    }

    public function test_list_categories_includes_description_and_counts(): void
    {
        $science = Category::factory()->create(['name' => 'Science', 'description' => 'Plain-language science']);
        Category::factory()->create(['name' => 'Empty']);
        [$a, $b] = Reading::factory()->for($science)->count(2)->create();
        $this->like($a, 2, read: true);
        $this->like($b, 1);

        DailyReadServer::tool(ListCategories::class)
            ->assertOk()
            ->assertSee([
                '"name":"Science"', '"description":"Plain-language science"',
                '"reading_count":2', '"like_count":3', '"read_count":2',
                '"name":"Empty"', '"reading_count":0',
            ]);
    }

    // --- HTTP auth -----------------------------------------------------------

    public function test_http_without_token_is_unauthorized(): void
    {
        $this->postJson('/mcp', $this->initialize())->assertUnauthorized();
    }

    public function test_http_with_wrong_token_is_unauthorized(): void
    {
        $this->postJson('/mcp', $this->initialize(), ['Authorization' => 'Bearer nope'])->assertUnauthorized();
        $this->postJson('/mcp/nope', $this->initialize())->assertUnauthorized();
    }

    public function test_http_with_bearer_token_works(): void
    {
        $this->postJson('/mcp', $this->initialize(), ['Authorization' => 'Bearer test-token-123'])
            ->assertOk()
            ->assertJsonPath('result.serverInfo.name', 'Daily Read');
    }

    public function test_http_with_token_in_path_works(): void
    {
        $this->postJson('/mcp/test-token-123', $this->initialize())
            ->assertOk()
            ->assertJsonPath('result.serverInfo.name', 'Daily Read');
    }

    public function test_http_is_disabled_when_token_is_empty(): void
    {
        config(['mcp.token' => '']);

        $this->postJson('/mcp', $this->initialize(), ['Authorization' => 'Bearer '])->assertUnauthorized();
    }
}
