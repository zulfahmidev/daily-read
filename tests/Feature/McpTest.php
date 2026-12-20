<?php

namespace Tests\Feature;

use App\Mcp\Servers\DailyReadServer;
use App\Mcp\Tools\CreateReading;
use App\Mcp\Tools\DeleteReading;
use App\Mcp\Tools\GetReading;
use App\Mcp\Tools\ListCategories;
use App\Mcp\Tools\ListReadings;
use App\Mcp\Tools\UpdateReading;
use App\Models\Reading;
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

    // --- Tools -------------------------------------------------------------

    public function test_create_then_get_reading(): void
    {
        DailyReadServer::tool(CreateReading::class, [
            'title' => 'Morning Stoicism',
            'category' => 'Philosophy',
            'content' => "# Hello\n\nBody text.",
            'date' => '2026-12-20',
        ])->assertOk()->assertSee('Morning Stoicism');

        $reading = Reading::sole();
        $this->assertSame('2026-12-20', $reading->date->format('Y-m-d'));
        $this->assertFalse($reading->liked);

        DailyReadServer::tool(GetReading::class, ['id' => $reading->id])
            ->assertOk()
            ->assertSee(['Morning Stoicism', 'Body text.']);
    }

    public function test_create_defaults_date_to_today(): void
    {
        $this->travelTo('2026-12-20 08:00:00');

        DailyReadServer::tool(CreateReading::class, [
            'title' => 'T', 'category' => 'C', 'content' => 'x',
        ])->assertOk();

        $this->assertSame('2026-12-20', Reading::sole()->date->format('Y-m-d'));
    }

    public function test_create_rejects_invalid_input(): void
    {
        DailyReadServer::tool(CreateReading::class, [
            'title' => '', 'category' => 'C', 'content' => 'x', 'date' => 'not-a-date',
        ])->assertHasErrors();

        $this->assertSame(0, Reading::count());
    }

    public function test_get_unknown_reading_is_an_error(): void
    {
        DailyReadServer::tool(GetReading::class, ['id' => 999])->assertHasErrors();
    }

    public function test_list_filters_by_liked_and_omits_content(): void
    {
        Reading::factory()->liked()->create(['title' => 'Loved one', 'content' => str_repeat('intro ', 60).'SECRET BODY']);
        Reading::factory()->create(['title' => 'Meh one']);

        DailyReadServer::tool(ListReadings::class, ['liked' => true])
            ->assertOk()
            ->assertSee('Loved one')
            ->assertDontSee('Meh one')
            ->assertDontSee('SECRET BODY');
    }

    public function test_list_filters_by_search_category_and_dates(): void
    {
        Reading::factory()->create(['title' => 'Alpha', 'category' => 'Science', 'date' => '2026-12-01']);
        Reading::factory()->create(['title' => 'Beta', 'category' => 'History', 'date' => '2026-12-10']);
        Reading::factory()->create(['title' => 'Alphabet', 'category' => 'Science', 'date' => '2026-12-15']);

        DailyReadServer::tool(ListReadings::class, ['search' => 'alpha', 'date_from' => '2026-12-05'])
            ->assertOk()->assertSee('Alphabet')->assertDontSee('"Alpha"')->assertDontSee('Beta');

        DailyReadServer::tool(ListReadings::class, ['category' => 'History'])
            ->assertOk()->assertSee('Beta')->assertDontSee('Alpha');
    }

    public function test_update_changes_fields_including_liked(): void
    {
        $reading = Reading::factory()->create(['title' => 'Old']);

        DailyReadServer::tool(UpdateReading::class, ['id' => $reading->id, 'title' => 'New', 'liked' => true])
            ->assertOk()->assertSee('New');

        $reading->refresh();
        $this->assertSame('New', $reading->title);
        $this->assertTrue($reading->liked);
    }

    public function test_delete_removes_reading(): void
    {
        $reading = Reading::factory()->create();

        DailyReadServer::tool(DeleteReading::class, ['id' => $reading->id])->assertOk();

        $this->assertSame(0, Reading::count());
    }

    public function test_list_categories_counts_readings_and_likes(): void
    {
        Reading::factory()->count(2)->create(['category' => 'Science']);
        Reading::factory()->liked()->create(['category' => 'Science']);
        Reading::factory()->create(['category' => 'History']);

        DailyReadServer::tool(ListCategories::class)
            ->assertOk()
            ->assertSee(['"category":"Science"', '"count":3', '"liked_count":1', '"category":"History"']);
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
