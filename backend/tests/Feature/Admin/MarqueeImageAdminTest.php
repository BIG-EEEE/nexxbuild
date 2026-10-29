<?php

namespace Tests\Feature\Admin;

use App\Models\MarqueeImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class MarqueeImageAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\RolePermissionSeeder']);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('Admin');

        return $user;
    }

    public function test_guests_cannot_reach_the_admin_marquee_images_index(): void
    {
        $this->get('/portal/admin/website/marquee-images')->assertRedirect('/login');
    }

    public function test_a_user_without_manage_website_permission_is_forbidden(): void
    {
        $client = User::factory()->create();
        $client->assignRole('Client');

        $this->actingAs($client)
            ->get('/portal/admin/website/marquee-images')
            ->assertForbidden();
    }

    public function test_an_admin_can_create_a_marquee_image(): void
    {
        $this->actingAs($this->admin())
            ->post('/portal/admin/website/marquee-images', [
                'path' => '/images/marquee/example.jpg',
                'alt_text' => 'Example screenshot',
                'is_active' => true,
                'order' => 0,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('marquee_images', [
            'path' => '/images/marquee/example.jpg',
            'is_active' => true,
        ]);
    }

    public function test_an_admin_can_update_and_deactivate_a_marquee_image(): void
    {
        $image = MarqueeImage::factory()->create(['is_active' => true]);

        $this->actingAs($this->admin())
            ->put("/portal/admin/website/marquee-images/{$image->id}", [
                'path' => $image->path,
                'alt_text' => $image->alt_text,
                'is_active' => false,
                'order' => $image->order,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('marquee_images', ['id' => $image->id, 'is_active' => false]);
    }

    public function test_an_admin_can_delete_a_marquee_image(): void
    {
        $image = MarqueeImage::factory()->create();

        $this->actingAs($this->admin())
            ->delete("/portal/admin/website/marquee-images/{$image->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('marquee_images', ['id' => $image->id]);
    }

    public function test_creating_a_marquee_image_requires_a_path(): void
    {
        $this->actingAs($this->admin())
            ->post('/portal/admin/website/marquee-images', [
                'alt_text' => 'Missing path',
            ])
            ->assertSessionHasErrors('path');
    }
}
