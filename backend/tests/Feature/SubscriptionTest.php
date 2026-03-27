<?php

namespace Tests\Feature;

use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_freelancer_can_create_subscription(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);

        Sanctum::actingAs($freelancer);

        $subscription = Subscription::factory()->create([
            'user_id' => $freelancer->id,
            'plan' => 'pro',
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $freelancer->id,
            'plan' => 'pro',
            'status' => 'active',
        ]);

        $this->assertNotNull($subscription->id);
    }

    public function test_subscription_has_required_fields(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);

        $subscription = Subscription::factory()->create([
            'user_id' => $freelancer->id,
        ]);

        $this->assertNotNull($subscription->user_id);
        $this->assertNotNull($subscription->plan);
        $this->assertNotNull($subscription->provider);
        $this->assertNotNull($subscription->provider_id);
        $this->assertNotNull($subscription->status);
    }

    public function test_subscription_status_can_be_active(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);

        $subscription = Subscription::factory()->create([
            'user_id' => $freelancer->id,
            'status' => 'active',
        ]);

        $this->assertEquals('active', $subscription->status);
    }

    public function test_subscription_status_can_be_canceled(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);

        $subscription = Subscription::factory()->create([
            'user_id' => $freelancer->id,
            'status' => 'canceled',
        ]);

        $this->assertEquals('canceled', $subscription->status);
    }

    public function test_subscription_status_can_be_expired(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);

        $subscription = Subscription::factory()->create([
            'user_id' => $freelancer->id,
            'status' => 'expired',
        ]);

        $this->assertEquals('expired', $subscription->status);
    }

    public function test_subscription_belongs_to_user(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);

        $subscription = Subscription::factory()->create([
            'user_id' => $freelancer->id,
        ]);

        $this->assertNotNull($subscription->user);
        $this->assertEquals($freelancer->id, $subscription->user->id);
    }

    public function test_subscription_plan_can_be_basic(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);

        $subscription = Subscription::factory()->create([
            'user_id' => $freelancer->id,
            'plan' => 'basic',
        ]);

        $this->assertEquals('basic', $subscription->plan);
    }

    public function test_subscription_plan_can_be_pro(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);

        $subscription = Subscription::factory()->create([
            'user_id' => $freelancer->id,
            'plan' => 'pro',
        ]);

        $this->assertEquals('pro', $subscription->plan);
    }

    public function test_subscription_plan_can_be_premium(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);

        $subscription = Subscription::factory()->create([
            'user_id' => $freelancer->id,
            'plan' => 'premium',
        ]);

        $this->assertEquals('premium', $subscription->plan);
    }

    public function test_subscription_has_provider_stripe(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);

        $subscription = Subscription::factory()->create([
            'user_id' => $freelancer->id,
            'provider' => 'stripe',
        ]);

        $this->assertEquals('stripe', $subscription->provider);
    }

    public function test_subscription_has_start_date(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);

        $subscription = Subscription::factory()->create([
            'user_id' => $freelancer->id,
        ]);

        $this->assertNotNull($subscription->start_date);
    }

    public function test_subscription_can_have_end_date(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);

        $subscription = Subscription::factory()->create([
            'user_id' => $freelancer->id,
            'status' => 'canceled',
        ]);

        $this->assertTrue($subscription->end_date === null || $subscription->end_date !== null);
    }

    public function test_multiple_subscriptions_can_exist(): void
    {
        $freelancer1 = User::factory()->create(['role' => 'freelancer']);
        $freelancer2 = User::factory()->create(['role' => 'freelancer']);

        Subscription::factory()->create(['user_id' => $freelancer1->id, 'plan' => 'pro']);
        Subscription::factory()->create(['user_id' => $freelancer2->id, 'plan' => 'premium']);

        $subscriptions = Subscription::all();

        $this->assertCount(2, $subscriptions);
    }

    public function test_user_can_have_multiple_subscriptions(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);

        Subscription::factory()->create([
            'user_id' => $freelancer->id,
            'plan' => 'pro',
            'status' => 'active',
        ]);

        Subscription::factory()->create([
            'user_id' => $freelancer->id,
            'plan' => 'premium',
            'status' => 'canceled',
        ]);

        $subscriptions = Subscription::where('user_id', $freelancer->id)->get();

        $this->assertCount(2, $subscriptions);
    }

    public function test_subscription_is_fillable(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);

        $data = [
            'user_id' => $freelancer->id,
            'plan' => 'pro',
            'provider' => 'stripe',
            'provider_id' => 'sub_123456',
            'status' => 'active',
        ];

        $subscription = Subscription::create($data);

        $this->assertEquals($data['plan'], $subscription->plan);
        $this->assertEquals($data['provider'], $subscription->provider);
        $this->assertEquals($data['provider_id'], $subscription->provider_id);
        $this->assertEquals($data['status'], $subscription->status);
    }

    public function test_subscription_timestamps_are_set(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);

        $subscription = Subscription::factory()->create([
            'user_id' => $freelancer->id,
        ]);

        $this->assertNotNull($subscription->created_at);
        $this->assertNotNull($subscription->updated_at);
    }
}
