<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProposalTest extends TestCase
{
    use RefreshDatabase;

    public function test_freelancer_can_submit_proposal_to_project(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);
        $client = User::factory()->create(['role' => 'user']);
        $project = Project::factory()->create(['client_id' => $client->id]);

        Sanctum::actingAs($freelancer);

        $payload = [
            'message' => 'I am very interested in this project. I have 5 years of experience.',
            'budget' => 500.00,
        ];

        $response = $this->postJson("/api/projects/{$project->id}/apply", $payload);

        $response->assertStatus(201);
        $response->assertJsonStructure(['id', 'project_id', 'freelancer_id', 'message', 'budget', 'status']);

        $this->assertDatabaseHas('proposals', [
            'project_id' => $project->id,
            'freelancer_id' => $freelancer->id,
            'message' => 'I am very interested in this project. I have 5 years of experience.',
            'budget' => 500.00,
        ]);
    }

    public function test_proposal_requires_message_and_budget(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);
        $client = User::factory()->create(['role' => 'user']);
        $project = Project::factory()->create(['client_id' => $client->id]);

        Sanctum::actingAs($freelancer);

        $response = $this->postJson("/api/projects/{$project->id}/apply", []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['message', 'budget']);
    }

    public function test_freelancer_can_apply_multiple_times_to_same_project(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);
        $client = User::factory()->create(['role' => 'user']);
        $project = Project::factory()->create(['client_id' => $client->id]);

        Sanctum::actingAs($freelancer);

        $payload = [
            'message' => 'First application',
            'budget' => 500.00,
        ];

        $response1 = $this->postJson("/api/projects/{$project->id}/apply", $payload);
        $response1->assertStatus(201);


        $payload2 = [
            'message' => 'Second application',
            'budget' => 600.00,
        ];

        $response2 = $this->postJson("/api/projects/{$project->id}/apply", $payload2);
        $response2->assertStatus(201);

        $this->assertDatabaseCount('proposals', 2);
    }

    public function test_freelancer_can_retrieve_own_proposals(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);
        $client = User::factory()->create(['role' => 'user']);
        $project1 = Project::factory()->create(['client_id' => $client->id]);
        $project2 = Project::factory()->create(['client_id' => $client->id]);

        Sanctum::actingAs($freelancer);

        $proposal1 = Proposal::factory()->create([
            'project_id' => $project1->id,
            'freelancer_id' => $freelancer->id,
            'message' => 'Proposal 1',
            'budget' => 500.00,
        ]);

        $proposal2 = Proposal::factory()->create([
            'project_id' => $project2->id,
            'freelancer_id' => $freelancer->id,
            'message' => 'Proposal 2',
            'budget' => 600.00,
        ]);

        $response = $this->getJson('/api/freelancer/proposals');

        $response->assertStatus(200);
        $response->assertJsonStructure(['data' => ['*' => ['id', 'project_id', 'project_name', 'status', 'created_at']], 'meta']);

        $this->assertCount(2, $response->json('data'));
    }

    public function test_client_can_retrieve_proposals_for_project(): void
    {
        $client = User::factory()->create(['role' => 'user']);
        $freelancer1 = User::factory()->create(['role' => 'freelancer']);
        $freelancer2 = User::factory()->create(['role' => 'freelancer']);

        $project = Project::factory()->create(['client_id' => $client->id]);

        Proposal::factory()->create([
            'project_id' => $project->id,
            'freelancer_id' => $freelancer1->id,
            'message' => 'Freelancer 1 proposal',
            'budget' => 500.00,
        ]);

        Proposal::factory()->create([
            'project_id' => $project->id,
            'freelancer_id' => $freelancer2->id,
            'message' => 'Freelancer 2 proposal',
            'budget' => 600.00,
        ]);

        Sanctum::actingAs($client);

        $response = $this->getJson("/api/client/projects/{$project->id}/proposals");

        $response->assertStatus(200);
        $response->assertJsonStructure(['data' => ['*' => ['id', 'freelancer', 'message', 'budget', 'status', 'created_at']], 'meta']);

        $this->assertCount(2, $response->json('data'));
    }

    public function test_client_can_view_proposal_details(): void
    {
        $client = User::factory()->create(['role' => 'user']);
        $freelancer = User::factory()->create(['role' => 'freelancer']);
        $project = Project::factory()->create(['client_id' => $client->id]);

        $proposal = Proposal::factory()->create([
            'project_id' => $project->id,
            'freelancer_id' => $freelancer->id,
            'message' => 'Detailed proposal message',
            'budget' => 750.00,
        ]);

        Sanctum::actingAs($client);

        $response = $this->postJson("/api/client/applications/{$proposal->id}/view");

        $response->assertStatus(200);
        $response->assertJsonStructure(['message']);

        $detailResponse = $this->getJson("/api/client/applications/{$proposal->id}");
        $detailResponse->assertStatus(200);
        $detailResponse->assertJsonStructure(['id', 'freelancer', 'project', 'proposal_text', 'budget', 'status']);
    }

    public function test_unauthenticated_user_cannot_submit_proposal(): void
    {
        $client = User::factory()->create(['role' => 'user']);
        $project = Project::factory()->create(['client_id' => $client->id]);

        $response = $this->postJson("/api/projects/{$project->id}/apply", [
            'message' => 'Unauthorized proposal',
            'budget' => 500.00,
        ]);

        $response->assertStatus(401);
    }

    public function test_proposal_budget_must_be_numeric(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);
        $client = User::factory()->create(['role' => 'user']);
        $project = Project::factory()->create(['client_id' => $client->id]);

        Sanctum::actingAs($freelancer);

        $response = $this->postJson("/api/projects/{$project->id}/apply", [
            'message' => 'Valid message',
            'budget' => 'not_a_number',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['budget']);
    }
}
