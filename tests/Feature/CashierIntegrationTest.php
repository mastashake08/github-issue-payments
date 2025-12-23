<?php

use App\Models\User;
use Illuminate\Support\Facades\Event;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    // Set a fake Stripe key for testing
    config(['cashier.key' => 'sk_test_fake']);
    config(['cashier.secret' => 'sk_test_fake']);
});

test('new user automatically gets a Stripe customer created', function () {
    // Mock Stripe API calls
    $this->partialMock(\Laravel\Cashier\Cashier::class);
    
    $user = User::factory()->create([
        'name' => 'John Doe',
        'email' => 'john@example.com',
    ]);

    // The stripe_id should be set after creation via the observer
    expect($user->fresh()->stripe_id)->not->toBeNull();
});

test('user can be retrieved as Stripe customer', function () {
    $user = User::factory()->create([
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
    ]);

    // User should have the Billable trait methods available
    expect($user)->toHaveMethod('createAsStripeCustomer');
    expect($user)->toHaveMethod('asStripeCustomer');
});

test('GitHub OAuth users also get Stripe customers', function () {
    $user = User::factory()->create([
        'name' => 'GitHub User',
        'email' => 'github@example.com',
        'github_id' => '12345',
        'github_username' => 'githubuser',
    ]);

    // Should have Stripe customer even when created via GitHub OAuth
    expect($user->fresh()->stripe_id)->not->toBeNull();
});

test('user model has Billable trait', function () {
    $user = new User();
    
    $traits = class_uses_recursive($user);
    
    expect($traits)->toContain(\Laravel\Cashier\Billable::class);
});
