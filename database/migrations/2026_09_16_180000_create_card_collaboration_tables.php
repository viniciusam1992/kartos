<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('card_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('card_comments')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
            $table->index(['card_id', 'created_at']);
        });

        Schema::create('card_comment_reactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('card_comment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('emoji', 16);
            $table->timestamps();
            $table->unique(['card_comment_id', 'user_id', 'emoji']);
            $table->index('card_comment_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('card_comment_reactions');
        Schema::dropIfExists('card_comments');
    }
};
