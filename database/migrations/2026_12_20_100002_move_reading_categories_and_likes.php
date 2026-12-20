<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Single-user -> multi-user:
 *  - readings.category (string) becomes a row in `categories` + readings.category_id
 *  - readings.liked = true becomes a like by the owner account in `reading_user`
 *
 * SQLite migrations are not transactional, so every step is safe to re-run
 * if a previous attempt died part-way.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('readings', 'category_id')) {
            Schema::table('readings', function (Blueprint $table) {
                $table->foreignId('category_id')->nullable()->after('title')->constrained()->restrictOnDelete();
            });
        }

        $now = now();

        if (Schema::hasColumn('readings', 'category')) {
            $idsByKey = DB::table('categories')->get(['id', 'name'])
                ->mapWithKeys(fn ($c) => [mb_strtolower(trim($c->name)) => $c->id])->all();

            foreach (DB::table('readings')->whereNull('category_id')->select('id', 'category')->orderBy('id')->get() as $reading) {
                $name = trim((string) $reading->category) ?: 'General';
                $key = mb_strtolower($name);

                $idsByKey[$key] ??= DB::table('categories')->insertGetId([
                    'name' => $name, 'created_at' => $now, 'updated_at' => $now,
                ]);

                DB::table('readings')->where('id', $reading->id)->update(['category_id' => $idsByKey[$key]]);
            }
        }

        if (Schema::hasColumn('readings', 'liked')) {
            $ownerId = DB::table('users')->whereRaw('LOWER(TRIM(email)) = ?', [mb_strtolower(trim((string) config('app.owner.email')))])->value('id')
                ?? DB::table('users')->orderBy('id')->value('id');

            if ($ownerId) {
                $likes = DB::table('readings')->where('liked', true)->pluck('id')
                    ->map(fn ($id) => [
                        'user_id' => $ownerId, 'reading_id' => $id, 'liked' => true,
                        'created_at' => $now, 'updated_at' => $now,
                    ])->all();

                if ($likes) {
                    DB::table('reading_user')->insertOrIgnore($likes);
                }
            }
        }

        Schema::table('readings', function (Blueprint $table) {
            foreach (['readings_category_index', 'readings_liked_index'] as $index) {
                if (Schema::hasIndex('readings', $index)) {
                    $table->dropIndex($index);
                }
            }
        });

        $drop = array_values(array_filter(['category', 'liked'], fn ($c) => Schema::hasColumn('readings', $c)));
        if ($drop) {
            Schema::table('readings', fn (Blueprint $table) => $table->dropColumn($drop));
        }
    }

    public function down(): void
    {
        Schema::table('readings', function (Blueprint $table) {
            $table->string('category', 100)->default('General')->index();
            $table->boolean('liked')->default(false)->index();
        });

        foreach (DB::table('categories')->get() as $category) {
            DB::table('readings')->where('category_id', $category->id)->update(['category' => $category->name]);
        }

        DB::table('readings')
            ->whereIn('id', DB::table('reading_user')->where('liked', true)->select('reading_id'))
            ->update(['liked' => true]);

        Schema::table('readings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
        });
    }
};
