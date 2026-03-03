<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('username')->unique();
            $table->string('email')->unique();
            $table->string('password');
            $table->enum('role', ['majstor', 'korisnik']);
            $table->boolean('terms_accepted')->default(false);
            $table->unsignedInteger('connections')->nullable();
            $table->unsignedInteger('posts_count')->default(0);
            $table->boolean('sponsored')->default(false);
            $table->json('websites')->nullable();
            $table->json('phones')->nullable();
            $table->json('location')->nullable();
            $table->json('additional_locations')->nullable();
            $table->json('additional_emails')->nullable();
            $table->json('additional_phones')->nullable();
            $table->json('profession')->nullable();
            $table->string('profile_image')->default('false');
            $table->boolean('profile_set_up')->default(false);
            $table->json('handyman_details')->nullable();
            $table->json('shown_informations')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
