<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('columns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('board_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('emoji')->nullable();
            $table->boolean('auto_sort_priority')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->index(['board_id', 'position']);
        });

        Schema::create('column_automations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('column_id')->constrained()->cascadeOnDelete();
            $table->string('action');
            $table->unsignedInteger('offset')->default(0);
            $table->timestamps();
            $table->index(['column_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('column_automations');
        Schema::dropIfExists('columns');
    }
};
