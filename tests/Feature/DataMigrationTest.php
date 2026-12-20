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
    private function migrateOldSchema(): void
    {
        Artisan::call('migrate:fresh', ['--path' => [
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/0001_01_01_000001_create_cache_table.php',
            'database/migrations/0001_01_01_000002_create_jobs_table.php',
            'database/migrations/2026_12_20_000000_create_readings_table.php',
        ]]);
        $this->assertTrue(Schema::hasColumn('readings', 'liked'));
    }

    public function test_old_categories_and_likes_are_migrated(): void
    {
        config(['app.owner.email' => 'owner@example.com']);
        $this->migrateOldSchema();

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

    public function test_mixed_case_owner_email_keeps_one_account_with_its_likes(): void
    {
        config(['app.owner.email' => 'Owner@Example.com', 'app.owner.password' => 'pw']);
        $this->migrateOldSchema();
        $owner = DB::table('users')->insertGetId(['name' => 'Owner', 'email' => 'Owner@Example.com', 'password' => \Illuminate\Support\Facades\Hash::make('old')]);
        DB::table('readings')->insert(['date' => '2026-12-01', 'title' => 'Liked', 'category' => 'A', 'content' => 'c', 'liked' => true]);

        Artisan::call('migrate');
        Artisan::call('owner:sync');

        $this->assertSame(['owner@example.com'], DB::table('users')->pluck('email')->all());
        $this->assertSame(1, ReadingState::where('user_id', $owner)->where('liked', true)->count());
        $this->post('/login', ['email' => 'Owner@Example.com', 'password' => 'pw'])->assertRedirect('/');
        $this->assertAuthenticatedAs(\App\Models\User::find($owner));
    }

    public function test_migration_resumes_after_a_partial_failure(): void
    {
        $this->migrateOldSchema();
        DB::table('readings')->insert(['date' => '2026-12-01', 'title' => 'One', 'category' => 'Science', 'content' => 'c', 'liked' => false]);

        // Simulate a previous run that died after adding the column and one category.
        Artisan::call('migrate', ['--path' => [
            'database/migrations/2026_12_20_100000_create_categories_table.php',
            'database/migrations/2026_12_20_100001_create_reading_user_table.php',
        ]]);
        Schema::table('readings', fn ($t) => $t->foreignId('category_id')->nullable()->constrained());
        DB::table('categories')->insert(['name' => 'Science']);

        $this->assertSame(0, Artisan::call('migrate'));

        $this->assertSame(['Science'], Category::pluck('name')->all());
        $this->assertSame('Science', Reading::sole()->category->name);
    }
}
