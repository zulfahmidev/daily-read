<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reading_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reading_id')->constrained()->cascadeOnDelete();
            $table->boolean('liked')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'reading_id']);
            $table->index(['reading_id', 'liked']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reading_user');
    }
};
