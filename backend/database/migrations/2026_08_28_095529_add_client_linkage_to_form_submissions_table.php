<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lets an authenticated submitter's request show up in their own
     * client portal, and lets an admin turn a submission into a real
     * Project while keeping the paper trail back to where it came from.
     * All three columns are nullable — every existing (and future
     * anonymous) submission is unaffected.
     */
    public function up(): void
    {
        Schema::table('form_submissions', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('form_id')->constrained()->nullOnDelete();
            $table->foreignId('client_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->foreignId('converted_project_id')->nullable()->after('client_id')->constrained('projects')->nullOnDelete();

            $table->index(['client_id']);
        });
    }

    public function down(): void
    {
        Schema::table('form_submissions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('client_id');
            $table->dropConstrainedForeignId('converted_project_id');
        });
    }
};
