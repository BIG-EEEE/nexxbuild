<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pending_two_factor_challenges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Hashed exactly like a password (Hash::make) -- never stored
            // in plaintext, matching the spec's requirement even though
            // this is a short-lived, single-use code rather than a
            // long-lived credential.
            $table->string('code_hash');
            $table->timestamp('expires_at');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('verified_at')->nullable();
            $table->string('ip_address')->nullable();
            // Carries the "remember me" choice from the password step
            // through to the post-OTP Auth::login() call, since login
            // itself hasn't happened yet at the point this row is created.
            $table->boolean('remember')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pending_two_factor_challenges');
    }
};
