<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Reading;
use App\Models\ReadingState;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Upgrading a database created by the single-user version keeps all data. */
class DataMigrationTest extends TestCase
{
    public function test_old_categories_and_likes_are_migrated(): void
    {
        config(['app.owner.email' => 'owner@example.com']);

        Artisan::call('migrate:fresh', ['--path' => [
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/0001_01_01_000001_create_cache_table.php',
            'database/migrations/0001_01_01_000002_create_jobs_table.php',
            'database/migrations/2026_12_20_000000_create_readings_table.php',
        ]]);
        $this->assertTrue(Schema::hasColumn('readings', 'liked'));

        $someone = DB::table('users')->insertGetId(['name' => 'X', 'email' => 'x@example.com', 'password' => 'x']);
        $owner = DB::table('users')->insertGetId(['name' => 'Owner', 'email' => 'owner@example.com', 'password' => 'x']);
        $row = fn ($title, $cat, $liked) => ['date' => '2026-12-01', 'title' => $title, 'category' => $cat, 'content' => 'c', 'liked' => $liked];
        DB::table('readings')->insert([
            $row('One', 'Philosophy', true),
            $row('Two', 'philosophy ', false),
            $row('Three', 'Science', true),
        ]);

        Artisan::call('migrate');

        $this->assertFalse(Schema::hasColumn('readings', 'liked'));
        $this->assertFalse(Schema::hasColumn('readings', 'category'));
        $this->assertEqualsCanonicalizing(['Philosophy', 'Science'], Category::pluck('name')->all());
        $this->assertSame('Philosophy', Reading::where('title', 'Two')->first()->category->name);
        $this->assertEqualsCanonicalizing(
            ['One', 'Three'],
            ReadingState::where('user_id', $owner)->where('liked', true)->get()->map(fn ($s) => $s->reading->title)->all(),
        );
        $this->assertSame(0, ReadingState::where('user_id', $someone)->count());
    }
}
