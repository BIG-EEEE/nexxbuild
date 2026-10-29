<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_submissions', function (Blueprint $table) {
            // Nullable, set-null on delete — a submitted inquiry should
            // never disappear just because the referenced plan was later
            // removed (M7 §17).
            $table->foreignId('pricing_plan_id')->nullable()->after('service')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('contact_submissions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pricing_plan_id');
        });
    }
};
