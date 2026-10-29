<?php

namespace Tests\Feature\Portal;

use App\Models\Client;
use App\Models\Project;
use App\Notifications\NewFileNotification;
use App\Notifications\NewInquiryNotification;
use App\Notifications\NewMessageNotification;
use App\Notifications\NewRequestNotification;
use App\Notifications\ProjectAssignedNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/**
 * M9 §12 / M12 §11 — operational notifications reach the right staff and
 * never leak to a client or an unrelated role.
 */
class NotificationScopeTest extends PortalTestCase
{
    public function test_a_new_public_inquiry_notifies_view_clients_holders_only(): void
    {
        Notification::fake();

        $admin = $this->admin();
        $developer = $this->developer();

        $this->post('/contact', [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'message' => 'We need a dashboard built.',
            'website' => '',
        ]);

        Notification::assertSentTo($admin, NewInquiryNotification::class);
        Notification::assertNotSentTo($developer, NewInquiryNotification::class);
    }

    public function test_a_new_client_request_notifies_staff_not_other_clients(): void
    {
        Notification::fake();

        $client = Client::factory()->create();
        $project = Project::factory()->for($client)->create();
        $requester = $this->clientUser($client);
        $otherClient = $this->clientUser();
        $pm = $this->projectManager();

        $this->actingAs($requester)->post("/portal/projects/{$project->slug}/requests", [
            'title' => 'Need the logo in SVG',
            'description' => 'Please export the logo as SVG.',
            'category' => 'content',
        ]);

        Notification::assertSentTo($pm, NewRequestNotification::class);
        Notification::assertNotSentTo($otherClient, NewRequestNotification::class);
    }

    public function test_a_client_visible_file_notifies_only_the_owning_clients_users(): void
    {
        Storage::fake('local');
        Notification::fake();

        $client = Client::factory()->create();
        $project = Project::factory()->for($client)->create();
        $projectUser = $this->clientUser($client);
        $otherClientUser = $this->clientUser();
        $admin = $this->admin();

        $this->actingAs($admin)->post("/portal/admin/website/projects/{$project->slug}/files", [
            'file' => UploadedFile::fake()->create('brief.pdf', 100),
            'category' => 'documents',
            'client_visible' => true,
        ]);

        Notification::assertSentTo($projectUser, NewFileNotification::class);
        Notification::assertNotSentTo($otherClientUser, NewFileNotification::class);
        Notification::assertNotSentTo($admin, NewFileNotification::class);
    }

    public function test_a_client_message_notifies_staff_not_other_clients(): void
    {
        Notification::fake();

        $client = Client::factory()->create();
        $project = Project::factory()->for($client)->create();
        $sender = $this->clientUser($client);
        $otherClientUser = $this->clientUser();
        $pm = $this->projectManager();

        $this->actingAs($sender)->post("/portal/projects/{$project->slug}/messages", [
            'body' => 'When is the next milestone due?',
        ]);

        Notification::assertSentTo($pm, NewMessageNotification::class);
        Notification::assertNotSentTo($otherClientUser, NewMessageNotification::class);
    }

    public function test_a_staff_message_notifies_only_the_owning_clients_users(): void
    {
        Notification::fake();

        $client = Client::factory()->create();
        $project = Project::factory()->for($client)->create();
        $projectUser = $this->clientUser($client);
        $otherClientUser = $this->clientUser();
        $admin = $this->admin();

        $this->actingAs($admin)->post("/portal/projects/{$project->slug}/messages", [
            'body' => 'The next milestone is due Friday.',
        ]);

        Notification::assertSentTo($projectUser, NewMessageNotification::class);
        Notification::assertNotSentTo($otherClientUser, NewMessageNotification::class);
    }

    public function test_a_project_assignment_notifies_only_the_assigned_staff_member(): void
    {
        Notification::fake();

        $project = Project::factory()->create();
        $assignee = $this->developer();
        $otherDeveloper = $this->developer();
        $admin = $this->admin();

        $this->actingAs($admin)->post("/portal/admin/website/projects/{$project->slug}/assignments", [
            'user_id' => $assignee->id,
            'role' => 'developer',
        ]);

        Notification::assertSentTo($assignee, ProjectAssignedNotification::class);
        Notification::assertNotSentTo($otherDeveloper, ProjectAssignedNotification::class);
    }
}
