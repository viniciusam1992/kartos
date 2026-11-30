<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('card_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20)->default('developer');
            $table->timestamps();
            $table->unique(['card_id', 'user_id', 'role']);
        });

        Schema::create('card_tag', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_id')->constrained('cards')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('tags')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['card_id', 'tag_id']);
        });

        Schema::create('card_version_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('version_card_id')->constrained('cards')->cascadeOnDelete();
            $table->foreignId('task_card_id')->constrained('cards')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['version_card_id', 'task_card_id']);
            $table->unique('task_card_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('card_version_tasks');
        Schema::dropIfExists('card_tag');
        Schema::dropIfExists('card_user');
    }
};
