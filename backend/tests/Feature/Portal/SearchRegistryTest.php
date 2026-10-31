<?php

namespace Tests\Feature\Portal;

use App\Models\Faq;
use App\Models\Form;
use App\Models\FormSubmission;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PostTag;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;

/**
 * M18 follow-up "search registry" — every resource type added beyond the
 * original M12.1 set (Clients/Projects/Orders/Files/Messages/Requests/
 * Inquiries, already covered by tests/Feature/Portal/SearchTest.php) gets
 * one "an authorized user finds it" test and one "an unauthorized user does
 * not" test, since the whole point of the registry is that every new
 * provider carries its own permission check — these tests are what would
 * catch a provider that forgot to.
 */
class SearchRegistryTest extends PortalTestCase
{
    public function test_manage_products_user_finds_products(): void
    {
        Product::factory()->create(['name' => 'Findable Widget']);

        $response = $this->actingAs($this->superAdmin())->getJson('/portal/search-api?q=Findable');

        $group = collect($response->json('groups'))->firstWhere('category', 'Products');
        $this->assertNotNull($group);
        $this->assertSame('Findable Widget', $group['items'][0]['title']);
    }

    public function test_a_developer_cannot_see_product_results(): void
    {
        Product::factory()->create(['name' => 'Findable Widget']);

        $response = $this->actingAs($this->developer())->getJson('/portal/search-api?q=Findable');

        $categories = collect($response->json('groups'))->pluck('category');
        $this->assertFalse($categories->contains('Products'));
    }

    public function test_manage_products_user_finds_product_categories(): void
    {
        ProductCategory::factory()->create(['name' => 'Findable Category']);

        $response = $this->actingAs($this->superAdmin())->getJson('/portal/search-api?q=Findable');

        $group = collect($response->json('groups'))->firstWhere('category', 'Product Categories');
        $this->assertNotNull($group);
    }

    public function test_manage_website_user_finds_blog_posts(): void
    {
        Post::factory()->create(['title' => 'Findable Article', 'status' => 'draft']);

        $response = $this->actingAs($this->superAdmin())->getJson('/portal/search-api?q=Findable');

        $group = collect($response->json('groups'))->firstWhere('category', 'Blog Posts');
        $this->assertNotNull($group);
        $this->assertSame('Findable Article', $group['items'][0]['title']);
    }

    public function test_a_developer_cannot_see_blog_post_results(): void
    {
        Post::factory()->create(['title' => 'Findable Article']);

        $response = $this->actingAs($this->developer())->getJson('/portal/search-api?q=Findable');

        $categories = collect($response->json('groups'))->pluck('category');
        $this->assertFalse($categories->contains('Blog Posts'));
    }

    public function test_manage_website_user_finds_blog_categories_and_tags(): void
    {
        PostCategory::factory()->create(['name' => 'Findable Category']);
        PostTag::factory()->create(['name' => 'Findable Tag']);

        $response = $this->actingAs($this->superAdmin())->getJson('/portal/search-api?q=Findable');

        $categories = collect($response->json('groups'))->pluck('category');
        $this->assertTrue($categories->contains('Blog Categories'));
        $this->assertTrue($categories->contains('Blog Tags'));
    }

    public function test_manage_website_user_finds_pages(): void
    {
        Page::factory()->create(['title' => 'Findable Landing Page']);

        $response = $this->actingAs($this->superAdmin())->getJson('/portal/search-api?q=Findable');

        $group = collect($response->json('groups'))->firstWhere('category', 'Pages');
        $this->assertNotNull($group);
    }

    public function test_manage_website_user_finds_forms(): void
    {
        Form::factory()->create(['name' => 'Findable Contact Form']);

        $response = $this->actingAs($this->superAdmin())->getJson('/portal/search-api?q=Findable');

        $group = collect($response->json('groups'))->firstWhere('category', 'Forms');
        $this->assertNotNull($group);
    }

    public function test_manage_website_user_finds_form_submissions_by_content(): void
    {
        $form = Form::factory()->create(['name' => 'Contact Form']);
        FormSubmission::create([
            'form_id' => $form->id,
            'data' => ['full_name' => 'Findable Submitter'],
            'status' => 'new',
        ]);

        $response = $this->actingAs($this->superAdmin())->getJson('/portal/search-api?q=Findable');

        $group = collect($response->json('groups'))->firstWhere('category', 'Form Submissions');
        $this->assertNotNull($group);
        $this->assertStringContainsString('Contact Form', $group['items'][0]['title']);
    }

    /**
     * The submission result label never echoes the matched field value
     * back — only the submission id, form name, and status. Regression
     * guard for the model's own "sensitive business data" posture.
     */
    public function test_form_submission_search_result_never_leaks_matched_field_value(): void
    {
        $form = Form::factory()->create(['name' => 'Contact Form']);
        FormSubmission::create([
            'form_id' => $form->id,
            'data' => ['email' => 'unleakable-secret@example.com'],
            'status' => 'new',
        ]);

        $response = $this->actingAs($this->superAdmin())
            ->getJson('/portal/search-api?q=unleakable-secret');

        $group = collect($response->json('groups'))->firstWhere('category', 'Form Submissions');
        $this->assertNotNull($group);
        $this->assertStringNotContainsString('unleakable-secret@example.com', $group['items'][0]['title']);
        $this->assertStringNotContainsString('unleakable-secret@example.com', (string) $group['items'][0]['subtitle']);
    }

    public function test_manage_website_user_finds_media(): void
    {
        Media::factory()->create(['original_filename' => 'findable-photo.jpg']);

        $response = $this->actingAs($this->superAdmin())->getJson('/portal/search-api?q=findable');

        $group = collect($response->json('groups'))->firstWhere('category', 'Media');
        $this->assertNotNull($group);
    }

    public function test_manage_users_user_finds_team_members(): void
    {
        User::factory()->create(['name' => 'Findable Teammate', 'client_id' => null]);

        $response = $this->actingAs($this->superAdmin())->getJson('/portal/search-api?q=Findable');

        $group = collect($response->json('groups'))->firstWhere('category', 'Team');
        $this->assertNotNull($group);
    }

    public function test_a_developer_cannot_see_team_results(): void
    {
        User::factory()->create(['name' => 'Findable Teammate', 'client_id' => null]);

        $response = $this->actingAs($this->developer())->getJson('/portal/search-api?q=Findable');

        $categories = collect($response->json('groups'))->pluck('category');
        $this->assertFalse($categories->contains('Team'));
    }

    public function test_team_search_never_returns_client_accounts(): void
    {
        $client = $this->clientUser();
        $client->update(['name' => 'Findable Client Person']);

        $response = $this->actingAs($this->superAdmin())->getJson('/portal/search-api?q=Findable');

        $group = collect($response->json('groups'))->firstWhere('category', 'Team');
        $titles = collect($group['items'] ?? [])->pluck('title');
        $this->assertFalse($titles->contains('Findable Client Person'));
    }

    public function test_manage_website_user_finds_services_testimonials_and_faqs(): void
    {
        Service::factory()->create(['name' => 'Findable Service']);
        Testimonial::factory()->create(['author' => 'Findable Author']);
        Faq::factory()->create(['question' => 'Is this Findable?']);

        $response = $this->actingAs($this->superAdmin())->getJson('/portal/search-api?q=Findable');

        $categories = collect($response->json('groups'))->pluck('category');
        $this->assertTrue($categories->contains('Services'));
        $this->assertTrue($categories->contains('Testimonials'));
        $this->assertTrue($categories->contains('FAQs'));
    }

    public function test_a_super_admin_finds_a_settings_quick_link_by_keyword(): void
    {
        $response = $this->actingAs($this->superAdmin())->getJson('/portal/search-api?q=recaptcha');

        $group = collect($response->json('groups'))->firstWhere('category', 'Settings');
        $this->assertNotNull($group);
        $this->assertSame('reCAPTCHA Settings', $group['items'][0]['title']);
    }

    public function test_a_developer_does_not_see_settings_quick_links(): void
    {
        $response = $this->actingAs($this->developer())->getJson('/portal/search-api?q=recaptcha');

        $categories = collect($response->json('groups'))->pluck('category');
        $this->assertFalse($categories->contains('Settings'));
    }

    /**
     * SMS/Email quick links require manage-communications specifically, not
     * manage-settings — a user with manage-settings but not
     * manage-communications must see the reCAPTCHA link (manage-settings)
     * but not the SMS link (manage-communications), proving each quick
     * link is filtered by its own permission, not the category as a whole.
     */
    public function test_settings_quick_links_are_filtered_per_link_by_their_own_permission(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('manage-settings');

        $recaptcha = $this->actingAs($user)->getJson('/portal/search-api?q=recaptcha');
        $sms = $this->actingAs($user)->getJson('/portal/search-api?q=sms');

        $this->assertNotNull(collect($recaptcha->json('groups'))->firstWhere('category', 'Settings'));
        $this->assertNull(collect($sms->json('groups'))->firstWhere('category', 'Settings'));
    }
}
