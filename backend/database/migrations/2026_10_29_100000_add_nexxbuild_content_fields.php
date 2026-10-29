<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * NexxBuild M5: additive columns so the public API can serve exactly the shapes the Next.js
 * frontend validates (frontend/src/lib/content/schema.ts). Nothing is dropped or renamed, so the
 * KMD behaviour that ships with the copied source keeps working.
 *
 * Money, client and internal fields on `projects` are untouched and never serialised publicly.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            // primary = a product we build; supporting = a capability that usually accompanies one.
            $table->string('tier', 16)->default('primary')->after('slug');
            $table->string('hero_heading')->nullable();
            $table->json('hero_intro')->nullable();      // string[] , one paragraph per item
            $table->json('problems')->nullable();        // string[]
            $table->json('deliverables')->nullable();    // {title, description}[]
            $table->json('process_steps')->nullable();   // {title, description}[]; null = shared steps
            $table->json('related_services')->nullable();// slug[], editorial neighbours only
            $table->string('cta_label')->nullable();
            $table->string('cta_href')->nullable();
            $table->timestamp('content_updated_at')->nullable();
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->string('category_label')->nullable();   // short display label, free text
            $table->json('context')->nullable();            // string[]
            $table->json('work')->nullable();               // {title, description}[]
            $table->json('solution')->nullable();           // string[]
            $table->json('outcomes')->nullable();           // string[]; verified results only
            $table->string('cover_alt')->nullable();
            $table->unsignedInteger('cover_width')->nullable();
            $table->unsignedInteger('cover_height')->nullable();
            // Publication permission gate: a project is public only when this is set as well as
            // is_public + published_at. Records imported from the old site start without it.
            $table->timestamp('permission_recorded_at')->nullable();
            $table->text('permission_note')->nullable();    // who approved, where it is recorded
            $table->timestamp('content_updated_at')->nullable();
        });

        Schema::table('project_media', function (Blueprint $table) {
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
        });

        Schema::table('seo_meta', function (Blueprint $table) {
            $table->string('og_title')->nullable();
            $table->string('og_description')->nullable();
            $table->string('og_image_alt')->nullable();
            $table->unsignedInteger('og_image_width')->nullable();
            $table->unsignedInteger('og_image_height')->nullable();
        });

        Schema::table('site_settings', function (Blueprint $table) {
            $table->string('tagline')->nullable();
            $table->text('company_description')->nullable();
            $table->string('sales_email')->nullable();
            $table->string('secondary_phone')->nullable();
        });

        Schema::table('technologies', function (Blueprint $table) {
            $table->string('logo_path')->nullable();        // root-relative or https URL of an official coloured logo
            $table->text('description')->nullable();
            $table->unsignedInteger('order')->default(0);
            $table->boolean('is_active')->default(true);
        });

        // A version or qualifier such as "Laravel 13" on the relationship, not on the catalogue entry.
        // `position` keeps the order an editor chose for this service or project's technologies.
        Schema::table('service_technology', function (Blueprint $table) {
            $table->string('label')->nullable();
            $table->unsignedInteger('position')->default(0);
        });
        Schema::table('project_technology', function (Blueprint $table) {
            $table->string('label')->nullable();
            $table->unsignedInteger('position')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('project_technology', fn (Blueprint $t) => $t->dropColumn(['label', 'position']));
        Schema::table('service_technology', fn (Blueprint $t) => $t->dropColumn(['label', 'position']));
        Schema::table('site_settings', fn (Blueprint $t) => $t->dropColumn(['tagline', 'company_description', 'sales_email', 'secondary_phone']));
        Schema::table('technologies', fn (Blueprint $t) => $t->dropColumn(['logo_path', 'description', 'order', 'is_active']));
        Schema::table('seo_meta', fn (Blueprint $t) => $t->dropColumn(['og_title', 'og_description', 'og_image_alt', 'og_image_width', 'og_image_height']));
        Schema::table('project_media', fn (Blueprint $t) => $t->dropColumn(['width', 'height']));
        Schema::table('projects', fn (Blueprint $t) => $t->dropColumn([
            'category_label', 'context', 'work', 'solution', 'outcomes', 'cover_alt', 'cover_width',
            'cover_height', 'permission_recorded_at', 'permission_note', 'content_updated_at',
        ]));
        Schema::table('services', fn (Blueprint $t) => $t->dropColumn([
            'tier', 'hero_heading', 'hero_intro', 'problems', 'deliverables', 'process_steps',
            'related_services', 'cta_label', 'cta_href', 'content_updated_at',
        ]));
    }
};
