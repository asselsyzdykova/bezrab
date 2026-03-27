<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

class CreateProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_can_create_project(): void
    {
        $client = User::factory()->create([
            'role' => 'user',
            'email_verified_at' => now(),
        ]);

        Sanctum::actingAs($client);
        $payload = [
            'title' => 'Test project',
            'description' => 'Something',
            'budget' => 'web development',
            'category' => 'Web Development',
            'tags' => ['vue', 'laravel'],
        ];
        $response = $this->postJson('/api/client/projects', $payload);

        $response
            ->assertStatus(201)
            ->assertJsonFragment(['title' => 'Test project']);

        $this->assertDatabaseHas('projects', [
            'title' => 'Test project',
            'client_id' => $client->id,
        ]);
    }
}
