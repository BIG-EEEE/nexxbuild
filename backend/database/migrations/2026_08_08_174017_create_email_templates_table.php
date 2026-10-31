<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Structurally controlled email content (M12 §7) — a fixed set of fields
 * per template, not a page builder. `key` identifies which platform email
 * this row customizes (e.g. `order_confirmation`); the Mailable falls
 * back to its own hardcoded copy when no row exists or the row is
 * inactive, so this table is additive, never a hard dependency.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_templates', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->string('subject');
            $table->text('intro');
            $table->string('button_label')->nullable();
            $table->text('footer')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_templates');
    }
};
