<?php

use App\Models\User;
use App\Models\Repository;
use App\Services\GitHubService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

test('user can view create issue page', function () {
    $user = User::factory()->create([
        'github_token' => 'test_token',
    ]);
    
    Http::fake([
        'api.github.com/user/repos*' => Http::response([
            [
                'id' => 123,
                'name' => 'test-repo',
                'full_name' => 'testuser/test-repo',
                'description' => 'Test repository',
                'html_url' => 'https://github.com/testuser/test-repo',
                'open_issues_count' => 5,
            ],
        ]),
    ]);
    
    $response = $this->actingAs($user)->get(route('github.issues.create'));
    
    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('github/CreateIssue')
        ->has('repositories')
        ->where('hasGithubAccount', true)
    );
});

test('user without github account is redirected from create issue page', function () {
    $user = User::factory()->create([
        'github_token' => null,
    ]);
    
    $response = $this->actingAs($user)->get(route('github.issues.create'));
    
    $response->assertRedirect(route('dashboard'));
    $response->assertSessionHas('error');
});

test('user can fetch labels for repository', function () {
    $user = User::factory()->create([
        'github_token' => 'test_token',
    ]);
    
    Http::fake([
        'api.github.com/repos/testuser/test-repo/labels' => Http::response([
            [
                'id' => 1,
                'name' => 'bug',
                'color' => 'd73a4a',
                'description' => 'Something isn\'t working',
            ],
            [
                'id' => 2,
                'name' => 'enhancement',
                'color' => 'a2eeef',
                'description' => 'New feature or request',
            ],
        ]),
    ]);
    
    $response = $this->actingAs($user)->post(route('github.issues.fetch-labels'), [
        'owner' => 'testuser',
        'repo' => 'test-repo',
    ]);
    
    $response->assertOk();
    $response->assertJson([
        'success' => true,
        'labels' => [
            ['name' => 'bug'],
            ['name' => 'enhancement'],
        ],
    ]);
});

test('user can fetch collaborators for repository', function () {
    $user = User::factory()->create([
        'github_token' => 'test_token',
    ]);
    
    Http::fake([
        'api.github.com/repos/testuser/test-repo/collaborators' => Http::response([
            [
                'id' => 1,
                'login' => 'collaborator1',
                'avatar_url' => 'https://avatars.githubusercontent.com/u/1',
            ],
        ]),
    ]);
    
    $response = $this->actingAs($user)->post(route('github.issues.fetch-collaborators'), [
        'owner' => 'testuser',
        'repo' => 'test-repo',
    ]);
    
    $response->assertOk();
    $response->assertJson([
        'success' => true,
        'collaborators' => [
            ['login' => 'collaborator1'],
        ],
    ]);
});

test('user can create github issue without bounty', function () {
    $user = User::factory()->create([
        'github_token' => 'test_token',
    ]);
    
    Http::fake([
        'api.github.com/repos/testuser/test-repo/issues' => Http::response([
            'number' => 123,
            'title' => 'Test Issue',
            'body' => 'Test body',
            'state' => 'open',
            'html_url' => 'https://github.com/testuser/test-repo/issues/123',
            'user' => ['login' => 'testuser'],
            'labels' => [
                ['name' => 'bug'],
            ],
            'created_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
        ]),
    ]);
    
    $response = $this->actingAs($user)->post(route('github.issues.store'), [
        'owner' => 'testuser',
        'repo' => 'test-repo',
        'title' => 'Test Issue',
        'body' => 'Test body',
        'labels' => ['bug'],
        'assignees' => [],
    ]);
    
    $response->assertRedirect();
    
    expect(\App\Models\Issue::count())->toBe(1);
    expect(\App\Models\Bounty::count())->toBe(0);
});

test('user can create github issue with bounty', function () {
    $user = User::factory()->create([
        'github_token' => 'test_token',
    ]);
    $user->createAsStripeCustomer();
    $user->creditBalance(20000); // $200
    
    Http::fake([
        'api.github.com/repos/testuser/test-repo/issues' => Http::response([
            'number' => 123,
            'title' => 'Test Issue with Bounty',
            'body' => 'Test body',
            'state' => 'open',
            'html_url' => 'https://github.com/testuser/test-repo/issues/123',
            'user' => ['login' => 'testuser'],
            'labels' => [
                ['name' => 'bug'],
                ['name' => 'bounty'],
            ],
            'created_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
        ]),
    ]);
    
    $response = $this->actingAs($user)->post(route('github.issues.store'), [
        'owner' => 'testuser',
        'repo' => 'test-repo',
        'title' => 'Test Issue with Bounty',
        'body' => 'Test body',
        'labels' => ['bug', 'bounty'],
        'assignees' => [],
        'bounty_amount_cents' => 5000, // $50
    ]);
    
    $response->assertRedirect();
    
    $issue = \App\Models\Issue::first();
    expect($issue)->not->toBeNull();
    expect($issue->title)->toBe('Test Issue with Bounty');
    
    $bounty = \App\Models\Bounty::first();
    expect($bounty)->not->toBeNull();
    expect($bounty->amount_cents)->toBe(5000);
    expect($bounty->service_fee_cents)->toBe(100);
    
    // Balance should be deducted ($50 + $1 service fee)
    expect($user->fresh()->balance())->toBe(14900);
});

test('creating issue with bounty fails if insufficient balance', function () {
    $user = User::factory()->create([
        'github_token' => 'test_token',
    ]);
    $user->createAsStripeCustomer();
    $user->creditBalance(500); // Only $5
    
    Http::fake([
        'api.github.com/repos/testuser/test-repo/issues' => Http::response([
            'number' => 123,
            'title' => 'Test Issue',
            'body' => 'Test body',
            'state' => 'open',
            'html_url' => 'https://github.com/testuser/test-repo/issues/123',
            'user' => ['login' => 'testuser'],
            'labels' => [],
            'created_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
        ]),
    ]);
    
    $response = $this->actingAs($user)->post(route('github.issues.store'), [
        'owner' => 'testuser',
        'repo' => 'test-repo',
        'title' => 'Test Issue',
        'body' => 'Test body',
        'labels' => [],
        'assignees' => [],
        'bounty_amount_cents' => 10000, // $100 (need $101 total)
    ]);
    
    $response->assertRedirect();
    $response->assertSessionHas('error');
    
    // Issue created on GitHub but no bounty
    expect(\App\Models\Issue::count())->toBe(1);
    expect(\App\Models\Bounty::count())->toBe(0);
});

test('github service can create issue with labels and assignees', function () {
    $user = User::factory()->create([
        'github_token' => 'test_token',
    ]);
    
    Http::fake([
        'api.github.com/repos/testuser/test-repo/issues' => Http::response([
            'number' => 456,
            'title' => 'New Feature',
            'body' => 'Implement this feature',
            'state' => 'open',
            'html_url' => 'https://github.com/testuser/test-repo/issues/456',
            'user' => ['login' => 'testuser'],
            'labels' => [
                ['name' => 'enhancement'],
                ['name' => 'priority-high'],
            ],
            'assignees' => [
                ['login' => 'developer1'],
            ],
            'created_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
        ]),
    ]);
    
    $service = app(GitHubService::class);
    
    $result = $service->createIssue(
        $user,
        'testuser',
        'test-repo',
        'New Feature',
        'Implement this feature',
        ['enhancement', 'priority-high'],
        ['developer1']
    );
    
    expect($result['number'])->toBe(456);
    expect($result['title'])->toBe('New Feature');
    expect($result['labels'])->toHaveCount(2);
    expect($result['assignees'])->toHaveCount(1);
});
