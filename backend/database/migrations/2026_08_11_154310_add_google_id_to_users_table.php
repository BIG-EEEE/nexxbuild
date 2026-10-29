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
        Schema::table('users', function (Blueprint $table) {
            // Nullable + unique: most users never sign in via Google. Only
            // ever set for a user who was already invited/created through
            // the existing invite flow — Google sign-in links an existing
            // account by matching email, it never creates a new one (see
            // GoogleAuthController), so this stays null for the vast
            // majority of rows.
            $table->string('google_id')->nullable()->unique()->after('email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('google_id');
        });
    }
};
