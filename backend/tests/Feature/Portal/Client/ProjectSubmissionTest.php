<?php

namespace Tests\Feature\Portal\Client;

use App\Models\Client;
use App\Models\Form;
use App\Models\FormSubmission;
use Tests\Feature\Portal\PortalTestCase;

class ProjectSubmissionTest extends PortalTestCase
{
    public function test_a_client_can_view_their_own_project_submission(): void
    {
        $client = Client::factory()->create();
        $user = $this->clientUser($client);
        $form = Form::factory()->create();
        $submission = FormSubmission::create(['form_id' => $form->id, 'client_id' => $client->id, 'data' => []]);

        $this->actingAs($user)
            ->get("/portal/project-submissions/{$submission->id}")
            ->assertOk();
    }

    public function test_a_client_cannot_view_another_clients_project_submission(): void
    {
        $ownClient = Client::factory()->create();
        $otherClient = Client::factory()->create();
        $user = $this->clientUser($ownClient);
        $form = Form::factory()->create();
        $submission = FormSubmission::create(['form_id' => $form->id, 'client_id' => $otherClient->id, 'data' => []]);

        $this->actingAs($user)
            ->get("/portal/project-submissions/{$submission->id}")
            ->assertForbidden();
    }

    public function test_a_guest_cannot_view_a_project_submission(): void
    {
        $form = Form::factory()->create();
        $submission = FormSubmission::create(['form_id' => $form->id, 'data' => []]);

        $this->get("/portal/project-submissions/{$submission->id}")->assertRedirect('/login');
    }

    public function test_index_only_lists_submissions_belonging_to_the_clients_own_account(): void
    {
        $client = Client::factory()->create();
        $user = $this->clientUser($client);
        $form = Form::factory()->create();
        $own = FormSubmission::create(['form_id' => $form->id, 'client_id' => $client->id, 'data' => []]);
        FormSubmission::create(['form_id' => $form->id, 'client_id' => Client::factory()->create()->id, 'data' => []]);

        $this->actingAs($user)
            ->get('/portal/project-submissions')
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Portal/Client/ProjectSubmissions/Index')
                ->has('submissions', 1)
                ->where('submissions.0.id', $own->id));
    }

    public function test_a_non_client_staff_user_gets_a_403(): void
    {
        $this->actingAs($this->admin())
            ->get('/portal/project-submissions')
            ->assertForbidden();
    }
}
