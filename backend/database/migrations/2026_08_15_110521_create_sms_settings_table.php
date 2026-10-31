<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Single-row settings table, same convention as EmailSetting/
        // RecaptchaSetting/PaymentSetting -- a generic HTTP-based SMS
        // provider configuration rather than one hard-coded vendor, so
        // an installation owner can point this at whichever gateway they
        // already have an account with, without a code change.
        Schema::create('sms_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled')->default(false);
            $table->string('provider_name')->nullable();
            $table->string('api_endpoint')->nullable();
            $table->string('http_method')->default('POST'); // GET|POST
            $table->string('auth_method')->default('bearer'); // bearer|header|basic|query
            $table->string('auth_header_name')->nullable(); // used when auth_method = header
            $table->string('auth_query_param')->nullable(); // used when auth_method = query
            $table->text('api_key')->nullable();
            $table->text('api_secret')->nullable();
            $table->string('sender_id')->nullable();
            $table->string('to_param')->default('to');
            $table->string('message_param')->default('message');
            $table->string('sender_param')->nullable();
            // Extra static/templated fields merged into every request --
            // the escape hatch for a provider's own quirks (e.g. a fixed
            // "username" field) without needing provider-specific code.
            // Values support {{to}}, {{message}}, {{sender_id}} placeholders.
            $table->json('extra_params')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_settings');
    }
};
