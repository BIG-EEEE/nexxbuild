<?php

namespace Tests\Feature;

use App\Models\ContactSubmission;
use App\Models\Order;
use App\Models\Product;
use App\Models\Project;
use App\Models\ProjectRequest;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Portal\PortalTestCase;

class DemoResetTest extends PortalTestCase
{
    protected function tearDown(): void
    {
        config(['demo.enabled' => false]);

        parent::tearDown();
    }

    public function test_reset_is_a_no_op_outside_demo_mode(): void
    {
        config(['demo.enabled' => false]);

        Artisan::call('demo:reset');

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_reset_clears_drift_left_by_a_demo_visitor_and_restores_known_good_content(): void
    {
        config(['demo.enabled' => true]);
        Storage::fake('public');

        Artisan::call('demo:content');

        $project = Project::query()->first();
        // Simulate a visitor submitting a request during a browsing session
        // — something the demo intentionally allows.
        ProjectRequest::factory()->create(['project_id' => $project->id, 'title' => 'A request a demo visitor added']);
        $extraRequestCountBefore = ProjectRequest::query()->count();

        Artisan::call('demo:reset');

        $this->assertGreaterThanOrEqual(6, Product::query()->count());
        $this->assertGreaterThanOrEqual(6, Project::query()->count());
        $this->assertGreaterThanOrEqual(3, Order::query()->count());
        $this->assertGreaterThanOrEqual(5, ContactSubmission::query()->count());

        $this->assertLessThan($extraRequestCountBefore, ProjectRequest::query()->count());
        $this->assertDatabaseMissing('project_requests', ['title' => 'A request a demo visitor added']);
    }

    public function test_reset_does_not_touch_demo_login_accounts(): void
    {
        config(['demo.enabled' => true]);
        Storage::fake('public');

        Artisan::call('demo:content');
        Artisan::call('demo:reset');

        $this->assertDatabaseHas('users', ['email' => 'demo-superadmin@kmdagency.demo']);
        $this->assertDatabaseHas('users', ['email' => 'demo-client@kmdagency.demo']);
    }
}
