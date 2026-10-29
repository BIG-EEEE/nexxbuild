<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Contact submissions had no admin-facing consumer before M8 — this adds
 * just enough state for a triage inbox: mark handled, and record which
 * Client a submission was converted into (M8 §31's public→client journey).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_submissions', function (Blueprint $table) {
            $table->timestamp('handled_at')->nullable()->after('user_agent');
            $table->foreignId('converted_client_id')->nullable()->after('handled_at')
                ->constrained('clients')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('contact_submissions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('converted_client_id');
            $table->dropColumn('handled_at');
        });
    }
};
