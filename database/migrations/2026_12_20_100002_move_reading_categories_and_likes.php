<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Single-user -> multi-user:
 *  - readings.category (string) becomes a row in `categories` + readings.category_id
 *  - readings.liked = true becomes a like by the owner account in `reading_user`
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('readings', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->after('title')->constrained()->restrictOnDelete();
        });

        $now = now();
        $idsByKey = [];

        foreach (DB::table('readings')->select('id', 'category')->orderBy('id')->get() as $reading) {
            $name = trim((string) $reading->category) ?: 'General';
            $key = mb_strtolower($name);

            $idsByKey[$key] ??= DB::table('categories')->insertGetId([
                'name' => $name, 'created_at' => $now, 'updated_at' => $now,
            ]);

            DB::table('readings')->where('id', $reading->id)->update(['category_id' => $idsByKey[$key]]);
        }

        $ownerId = DB::table('users')->where('email', config('app.owner.email'))->value('id')
            ?? DB::table('users')->orderBy('id')->value('id');

        if ($ownerId) {
            $likes = DB::table('readings')->where('liked', true)->pluck('id')
                ->map(fn ($id) => [
                    'user_id' => $ownerId, 'reading_id' => $id, 'liked' => true,
                    'created_at' => $now, 'updated_at' => $now,
                ])->all();

            if ($likes) {
                DB::table('reading_user')->insert($likes);
            }
        }

        Schema::table('readings', function (Blueprint $table) {
            $table->dropIndex(['category']);
            $table->dropIndex(['liked']);
        });
        Schema::table('readings', function (Blueprint $table) {
            $table->dropColumn(['category', 'liked']);
        });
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
