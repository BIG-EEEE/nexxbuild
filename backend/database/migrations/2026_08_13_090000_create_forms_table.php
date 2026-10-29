<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * M17 Form Builder. `status` mirrors Page/Post's draft/published
     * posture (draft never accepts public submissions). Notification
     * config stays intentionally plain (no arbitrary-token templating
     * surface like EmailTemplate's TOKENS system) — a form's field set is
     * dynamic per-form, so the notification email is generated from the
     * actual submitted field labels/values rather than an admin-authored
     * template string.
     */
    public function up(): void
    {
        Schema::create('forms', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('description', 300)->nullable();
            $table->boolean('is_multistep')->default(false);
            $table->string('status')->default('draft');
            $table->string('success_message', 300)->nullable();
            $table->string('redirect_url')->nullable();
            $table->boolean('notify_admin')->default(true);
            // Comma-separated list — falls back to every `manage-website`
            // user's email when empty, same "no dead configuration"
            // posture as everything else in this app.
            $table->text('admin_recipient_emails')->nullable();
            $table->boolean('send_confirmation')->default(false);
            $table->string('confirmation_subject')->nullable();
            $table->string('confirmation_message', 500)->nullable();
            $table->boolean('recaptcha_enabled')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forms');
    }
};
