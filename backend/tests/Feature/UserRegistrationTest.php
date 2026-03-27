<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_as_freelancer(): void
    {
        $payload = [
            'name' => 'John Freelancer',
            'email' => 'john.freelancer@student.ukf.sk',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'freelancer',
            'university' => 'Test University',
            'study_year' => "3. ročník",
        ];

        $response = $this->postJson('/api/register', $payload);

        $response->assertStatus(200);
        $response->assertJsonStructure(['user']);

        $this->assertDatabaseHas('users', [
            'email' => 'john.freelancer@student.ukf.sk',
            'role' => 'freelancer',
        ]);

        $user = User::where('email', 'john.freelancer@student.ukf.sk')->first();
        $this->assertNotNull($user);
        $this->assertNull($user->email_verified_at);
    }

    public function test_user_can_register_as_client(): void
    {
        $payload = [
            'name' => 'Jane Client',
            'email' => 'jane@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'user',
            'university' => null,
            'study_year' => null,
        ];

        $response = $this->postJson('/api/register', $payload);

        $response->assertStatus(200);

        $this->assertDatabaseHas('users', [
            'email' => 'jane@example.com',
            'role' => 'user',
        ]);
    }

    public function test_registration_fails_with_existing_email(): void
    {
        User::factory()->create([
            'email' => 'existing@example.com',
        ]);

        $payload = [
            'name' => 'Another User',
            'email' => 'existing@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'freelancer',
        ];

        $response = $this->postJson('/api/register', $payload);

        $response->assertStatus(422);
    }

    public function test_user_cannot_login_before_email_verification(): void
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => bcrypt('password123'),
            'email_verified_at' => null,
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'test@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(403);
    }

    public function test_user_can_login_after_email_verification(): void
    {
        $user = User::factory()->create([
            'email' => 'verified@example.com',
            'password' => bcrypt('password123'),
            'email_verified_at' => now(),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'verified@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure(['user']);
    }
}
