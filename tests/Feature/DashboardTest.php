<?php

use App\Models\Bounty;
use App\Models\Issue;
use App\Models\Repository;
use App\Models\User;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertStatus(200);
});

test('dashboard shows statistics', function () {
    $user = User::factory()->create();
    
    // Create some bounties
    $repo = Repository::factory()->create(['owner_id' => $user->id]);
    $issue1 = Issue::factory()->create(['repository_id' => $repo->id]);
    $issue2 = Issue::factory()->create(['repository_id' => $repo->id]);
    
    Bounty::factory()->create([
        'issue_id' => $issue1->id,
        'creator_id' => $user->id,
        'amount_cents' => 5000,
        'status' => 'open',
    ]);
    
    Bounty::factory()->create([
        'issue_id' => $issue2->id,
        'creator_id' => $user->id,
        'amount_cents' => 3000,
        'status' => 'open',
    ]);
    
    $response = $this->actingAs($user)->get(route('dashboard'));
    
    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Dashboard')
        ->has('stats')
        ->where('stats.total_bounties', 2)
        ->where('stats.open_bounties', 2)
        ->where('stats.total_value', 8000) // 5000 + 3000
        ->where('stats.my_bounties', 2)
    );
});

test('dashboard shows recent bounties', function () {
    $user = User::factory()->create();
    $repo = Repository::factory()->create(['owner_id' => $user->id]);
    
    // Create 3 bounties
    for ($i = 0; $i < 3; $i++) {
        $issue = Issue::factory()->create([
            'repository_id' => $repo->id,
            'title' => "Test Issue {$i}",
        ]);
        
        Bounty::factory()->create([
            'issue_id' => $issue->id,
            'creator_id' => $user->id,
            'amount_cents' => 1000 * ($i + 1),
            'status' => 'open',
        ]);
    }
    
    $response = $this->actingAs($user)->get(route('dashboard'));
    
    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Dashboard')
        ->has('recentBounties', 3)
        ->has('recentBounties.0', fn ($bounty) => $bounty
            ->has('id')
            ->has('title')
            ->has('repository')
            ->has('amount_cents')
            ->has('amount_dollars')
            ->has('created_at')
            ->has('creator')
            ->has('labels')
            ->has('github_url')
        )
    );
});

test('dashboard limits bounties to 10', function () {
    $user = User::factory()->create();
    $repo = Repository::factory()->create(['owner_id' => $user->id]);
    
    // Create 15 bounties
    for ($i = 0; $i < 15; $i++) {
        $issue = Issue::factory()->create(['repository_id' => $repo->id]);
        Bounty::factory()->create([
            'issue_id' => $issue->id,
            'creator_id' => $user->id,
            'status' => 'open',
        ]);
    }
    
    $response = $this->actingAs($user)->get(route('dashboard'));
    
    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Dashboard')
        ->has('recentBounties', 10) // Should only show 10
        ->where('stats.total_bounties', 15)
    );
});

test('dashboard only shows open bounties', function () {
    $user = User::factory()->create();
    $repo = Repository::factory()->create(['owner_id' => $user->id]);
    
    // Create open bounty
    $issue1 = Issue::factory()->create(['repository_id' => $repo->id]);
    Bounty::factory()->create([
        'issue_id' => $issue1->id,
        'creator_id' => $user->id,
        'status' => 'open',
    ]);
    
    // Create claimed bounty
    $issue2 = Issue::factory()->create(['repository_id' => $repo->id]);
    Bounty::factory()->create([
        'issue_id' => $issue2->id,
        'creator_id' => $user->id,
        'status' => 'claimed',
    ]);
    
    // Create completed bounty
    $issue3 = Issue::factory()->create(['repository_id' => $repo->id]);
    Bounty::factory()->create([
        'issue_id' => $issue3->id,
        'creator_id' => $user->id,
        'status' => 'completed',
    ]);
    
    $response = $this->actingAs($user)->get(route('dashboard'));
    
    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Dashboard')
        ->has('recentBounties', 1) // Only open bounty
        ->where('stats.open_bounties', 1)
        ->where('stats.total_bounties', 3) // All bounties
    );
});

test('dashboard works without repository relationship', function () {
    $user = User::factory()->create();
    
    // Create issue without repository_id (legacy data)
    $issue = Issue::factory()->create([
        'repository_id' => null,
        'github_repo_owner' => 'testuser',
        'github_repo_name' => 'test-repo',
    ]);
    
    Bounty::factory()->create([
        'issue_id' => $issue->id,
        'creator_id' => $user->id,
        'status' => 'open',
    ]);
    
    $response = $this->actingAs($user)->get(route('dashboard'));
    
    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Dashboard')
        ->has('recentBounties', 1)
        ->where('recentBounties.0.repository', 'testuser/test-repo')
    );
});