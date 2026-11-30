<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('boards', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('wallpaper')->nullable();
            $table->string('wallpaper_image_path')->nullable();
            $table->boolean('wallpaper_is_dark')->default(false);
            $table->timestamps();
        });

        Schema::create('board_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('board_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role')->default('member');
            $table->unique(['board_id', 'user_id']);
            $table->timestamps();
        });

        Schema::create('board_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('board_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('permission');
            $table->unique(['board_id', 'user_id', 'permission']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('board_permissions');
        Schema::dropIfExists('board_user');
        Schema::dropIfExists('boards');
    }
};
