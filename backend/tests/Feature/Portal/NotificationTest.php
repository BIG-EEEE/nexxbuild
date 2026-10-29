<?php

namespace Tests\Feature\Portal;

use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectMilestone;
use App\Notifications\ApprovalRequestedNotification;

class NotificationTest extends PortalTestCase
{
    public function test_a_user_can_mark_their_own_notification_read(): void
    {
        $client = Client::factory()->create();
        $user = $this->clientUser($client);
        $project = Project::factory()->create(['client_id' => $client->id]);
        $milestone = ProjectMilestone::factory()->for($project)->create();
        $user->notify(new ApprovalRequestedNotification($milestone));
        $notification = $user->notifications()->first();

        $this->actingAs($user)
            ->post("/portal/notifications/{$notification->id}/read")
            ->assertRedirect();

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_a_user_cannot_mark_another_users_notification_read(): void
    {
        $client = Client::factory()->create();
        $owner = $this->clientUser($client);
        $intruder = $this->clientUser();
        $project = Project::factory()->create(['client_id' => $client->id]);
        $milestone = ProjectMilestone::factory()->for($project)->create();
        $owner->notify(new ApprovalRequestedNotification($milestone));
        $notification = $owner->notifications()->first();

        $this->actingAs($intruder)
            ->post("/portal/notifications/{$notification->id}/read")
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_mark_all_read_only_affects_the_current_user(): void
    {
        $client = Client::factory()->create();
        $user = $this->clientUser($client);
        $project = Project::factory()->create(['client_id' => $client->id]);
        $milestone = ProjectMilestone::factory()->for($project)->create();
        $user->notify(new ApprovalRequestedNotification($milestone));

        $this->actingAs($user)
            ->post('/portal/notifications/read-all')
            ->assertRedirect();

        $this->assertSame(0, $user->fresh()->unreadNotifications()->count());
    }
}
