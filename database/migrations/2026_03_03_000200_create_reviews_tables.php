<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('entity_id')->constrained('users')->cascadeOnDelete();
            $table->text('text');
            $table->integer('rating')->default(0);
            $table->timestamps();
        });

        Schema::create('review_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->constrained('reviews')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->smallInteger('vote');
            $table->timestamps();
            $table->unique(['review_id', 'user_id']);
        });

        Schema::create('review_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->constrained('reviews')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('text');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('user_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('host_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('guest_user_id')->constrained('users')->cascadeOnDelete();
            $table->integer('rating');
            $table->text('recommendation');
            $table->timestamps();
            $table->unique(['host_user_id', 'guest_user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_ratings');
        Schema::dropIfExists('review_replies');
        Schema::dropIfExists('review_votes');
        Schema::dropIfExists('reviews');
    }
};
