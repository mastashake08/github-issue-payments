<?php

use App\Models\Bounty;
use App\Models\Issue;
use App\Models\Repository;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Cashier\Cashier;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Mock Stripe to avoid actual API calls
    Cashier::fake();
});

test('user can create bounty with sufficient balance', function () {
    $user = User::factory()->create();
    $user->createAsStripeCustomer();
    
    // Add $200 to customer balance
    $user->creditBalance(20000); // 20000 cents = $200
    
    $repo = Repository::factory()->create(['owner_id' => $user->id]);
    $issue = Issue::factory()->create(['repository_id' => $repo->id]);
    
    $response = $this->actingAs($user)->post(route('bounties.store'), [
        'issue_id' => $issue->id,
        'amount' => 10000, // $100 bounty
    ]);
    
    $response->assertRedirect();
    
    // Verify bounty created
    expect(Bounty::count())->toBe(1);
    
    $bounty = Bounty::first();
    expect($bounty->amount_cents)->toBe(10000);
    expect($bounty->service_fee_cents)->toBe(100); // $1.00
    expect($bounty->total_amount_cents)->toBe(10100);
    expect($bounty->status)->toBe('open');
    expect($bounty->creator_id)->toBe($user->id);
});

test('bounty creation fails with insufficient balance', function () {
    $user = User::factory()->create();
    $user->createAsStripeCustomer();
    
    // Only $5 balance
    $user->creditBalance(500);
    
    $repo = Repository::factory()->create(['owner_id' => $user->id]);
    $issue = Issue::factory()->create(['repository_id' => $repo->id]);
    
    $response = $this->actingAs($user)->post(route('bounties.store'), [
        'issue_id' => $issue->id,
        'amount' => 10000, // $100 bounty requires $101 total
    ]);
    
    $response->assertSessionHasErrors('balance');
    expect(Bounty::count())->toBe(0);
});

test('service fee is always $1.00', function () {
    $user = User::factory()->create();
    $user->createAsStripeCustomer();
    $user->creditBalance(100000); // $1000
    
    $repo = Repository::factory()->create(['owner_id' => $user->id]);
    $issue = Issue::factory()->create(['repository_id' => $repo->id]);
    
    $this->actingAs($user)->post(route('bounties.store'), [
        'issue_id' => $issue->id,
        'amount' => 50000, // $500
    ]);
    
    $bounty = Bounty::first();
    expect($bounty->service_fee_cents)->toBe(100);
    expect($bounty->total_amount_cents)->toBe(50100);
});

test('user can view their balance', function () {
    $user = User::factory()->create();
    $user->createAsStripeCustomer();
    $user->creditBalance(15000); // $150
    
    $response = $this->actingAs($user)->get(route('balance.index'));
    
    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Balance/Index')
        ->has('balance')
        ->where('balance', 15000)
    );
});

test('user can add funds to balance via checkout', function () {
    $user = User::factory()->create();
    $user->createAsStripeCustomer();
    
    $response = $this->actingAs($user)->post(route('balance.add'), [
        'amount' => 10000, // $100
    ]);
    
    $response->assertOk();
    $response->assertJson(['url' => true]);
});

test('bounty requires minimum amount', function () {
    $user = User::factory()->create();
    $user->createAsStripeCustomer();
    $user->creditBalance(10000);
    
    $repo = Repository::factory()->create(['owner_id' => $user->id]);
    $issue = Issue::factory()->create(['repository_id' => $repo->id]);
    
    $response = $this->actingAs($user)->post(route('bounties.store'), [
        'issue_id' => $issue->id,
        'amount' => 99, // Less than $1.00
    ]);
    
    $response->assertSessionHasErrors('amount');
});

test('user can view invoices', function () {
    $user = User::factory()->create();
    $user->createAsStripeCustomer();
    
    $response = $this->actingAs($user)->get(route('billing.invoices'));
    
    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Billing/Invoices')
    );
});

test('user can access billing portal', function () {
    $user = User::factory()->create();
    $user->createAsStripeCustomer();
    
    $response = $this->actingAs($user)->get(route('billing.portal'));
    
    $response->assertRedirect();
});

test('bounty cannot be created on non-existent issue', function () {
    $user = User::factory()->create();
    $user->createAsStripeCustomer();
    $user->creditBalance(10000);
    
    $response = $this->actingAs($user)->post(route('bounties.store'), [
        'issue_id' => 99999,
        'amount' => 5000,
    ]);
    
    $response->assertSessionHasErrors('issue_id');
});

test('user can only create bounty on their own repository issues', function () {
    $user = User::factory()->create();
    $user->createAsStripeCustomer();
    $user->creditBalance(10000);
    
    $otherUser = User::factory()->create();
    $repo = Repository::factory()->create(['owner_id' => $otherUser->id]);
    $issue = Issue::factory()->create(['repository_id' => $repo->id]);
    
    $response = $this->actingAs($user)->post(route('bounties.store'), [
        'issue_id' => $issue->id,
        'amount' => 5000,
    ]);
    
    $response->assertForbidden();
});

