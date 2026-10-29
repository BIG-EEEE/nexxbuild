<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Public blog authorship reuses the existing User system entirely
     * (M13 §4/§43) — no second identity table. `slug` is generated
     * automatically the first time a user is assigned as a post's author
     * (never a manually-typed field), giving `/blog/author/{slug}` a
     * stable segment. `bio` is optional, editable on the user's own
     * Profile page, and is the only piece of profile data ever exposed
     * publicly — name/email/role stay internal.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('name');
            $table->text('bio')->nullable()->after('slug');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['slug', 'bio']);
        });
    }
};
