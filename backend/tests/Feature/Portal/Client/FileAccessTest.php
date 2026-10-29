<?php

namespace Tests\Feature\Portal\Client;

use App\Models\Client;
use App\Models\Project;
use App\Models\ProjectFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Portal\PortalTestCase;

class FileAccessTest extends PortalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_a_client_can_download_their_own_visible_file(): void
    {
        $client = Client::factory()->create();
        $user = $this->clientUser($client);
        $project = Project::factory()->create(['client_id' => $client->id]);
        $file = ProjectFile::factory()->for($project)->create([
            'path' => 'project-files/test.pdf',
            'client_visible' => true,
        ]);
        Storage::disk('local')->put('project-files/test.pdf', 'contents');

        $this->actingAs($user)
            ->get("/portal/files/{$file->id}/download")
            ->assertOk();
    }

    public function test_a_client_cannot_download_a_file_marked_hidden(): void
    {
        $client = Client::factory()->create();
        $user = $this->clientUser($client);
        $project = Project::factory()->create(['client_id' => $client->id]);
        $file = ProjectFile::factory()->for($project)->hidden()->create(['path' => 'project-files/secret.pdf']);
        Storage::disk('local')->put('project-files/secret.pdf', 'contents');

        $this->actingAs($user)
            ->get("/portal/files/{$file->id}/download")
            ->assertForbidden();
    }

    public function test_a_client_cannot_download_another_clients_file(): void
    {
        $ownProject = Project::factory()->create(['client_id' => Client::factory()->create()->id]);
        $otherProject = Project::factory()->create(['client_id' => Client::factory()->create()->id]);
        $user = $this->clientUser($ownProject->client);
        $file = ProjectFile::factory()->for($otherProject)->create(['path' => 'project-files/other.pdf']);
        Storage::disk('local')->put('project-files/other.pdf', 'contents');

        $this->actingAs($user)
            ->get("/portal/files/{$file->id}/download")
            ->assertForbidden();
    }

    public function test_hidden_files_are_excluded_from_the_client_project_view(): void
    {
        $client = Client::factory()->create();
        $user = $this->clientUser($client);
        $project = Project::factory()->create(['client_id' => $client->id]);
        ProjectFile::factory()->for($project)->create(['original_filename' => 'visible.pdf']);
        ProjectFile::factory()->for($project)->hidden()->create(['original_filename' => 'hidden.pdf']);

        $response = $this->actingAs($user)->get("/portal/projects/{$project->slug}");

        $response->assertOk();
        $response->assertSee('visible.pdf');
        $response->assertDontSee('hidden.pdf');
    }

    public function test_staff_can_upload_a_file_to_a_project(): void
    {
        $project = Project::factory()->create(['client_id' => Client::factory()->create()->id]);

        $this->actingAs($this->admin())
            ->post("/portal/admin/website/projects/{$project->slug}/files", [
                'file' => UploadedFile::fake()->create('brief.pdf', 100),
                'category' => 'documents',
                'client_visible' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('project_files', [
            'project_id' => $project->id,
            'original_filename' => 'brief.pdf',
            'category' => 'documents',
        ]);
    }

    public function test_a_client_cannot_upload_a_file(): void
    {
        $client = Client::factory()->create();
        $user = $this->clientUser($client);
        $project = Project::factory()->create(['client_id' => $client->id]);

        $this->actingAs($user)
            ->post("/portal/admin/website/projects/{$project->slug}/files", [
                'file' => UploadedFile::fake()->create('sneaky.pdf', 10),
                'category' => 'documents',
            ])
            ->assertForbidden();
    }

    public function test_staff_can_delete_a_file(): void
    {
        $project = Project::factory()->create(['client_id' => Client::factory()->create()->id]);
        $file = ProjectFile::factory()->for($project)->create(['path' => 'project-files/gone.pdf']);
        Storage::disk('local')->put('project-files/gone.pdf', 'contents');

        $this->actingAs($this->admin())
            ->delete("/portal/admin/website/projects/{$project->slug}/files/{$file->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('project_files', ['id' => $file->id]);
    }

    public function test_a_client_cannot_delete_a_file(): void
    {
        $client = Client::factory()->create();
        $user = $this->clientUser($client);
        $project = Project::factory()->create(['client_id' => $client->id]);
        $file = ProjectFile::factory()->for($project)->create();

        $this->actingAs($user)
            ->delete("/portal/admin/website/projects/{$project->slug}/files/{$file->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('project_files', ['id' => $file->id]);
    }
}
