<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('board_id')->constrained('boards')->cascadeOnDelete();
            $table->string('name');
            $table->string('color')->default('#e2e8f0');
            $table->string('emoji')->nullable();
            $table->timestamps();
            $table->unique(['board_id', 'name']);
            $table->index('board_id');
        });

        Schema::create('systems', function (Blueprint $table) {
            $table->id();
            $table->foreignId('board_id')->constrained('boards')->cascadeOnDelete();
            $table->string('name');
            $table->string('color')->default('#e2e8f0');
            $table->string('emoji')->nullable();
            $table->string('icon')->nullable();
            $table->timestamps();
            $table->unique(['board_id', 'name']);
            $table->index('board_id');
        });

        Schema::create('priorities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('board_id')->constrained('boards')->cascadeOnDelete();
            $table->string('name');
            $table->string('color')->default('#e2e8f0');
            $table->unsignedInteger('sort')->default(1);
            $table->timestamps();
            $table->unique(['board_id', 'name']);
            $table->index('board_id');
        });

        Schema::create('types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('board_id')->constrained('boards')->cascadeOnDelete();
            $table->string('name');
            $table->string('color')->default('#e2e8f0');
            $table->string('emoji')->nullable();
            $table->timestamps();
            $table->unique(['board_id', 'name']);
            $table->index('board_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('types');
        Schema::dropIfExists('priorities');
        Schema::dropIfExists('systems');
        Schema::dropIfExists('tags');
    }
};
