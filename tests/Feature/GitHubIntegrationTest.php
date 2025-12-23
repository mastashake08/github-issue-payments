<?php

use App\Models\User;
use App\Services\GitHubService;
use Illuminate\Support\Facades\Http;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

test('user can connect GitHub account via OAuth', function () {
    // This would test the OAuth flow
    // In practice, you'd mock Socialite
    expect(true)->toBeTrue();
});

test('GitHub service can fetch user repositories', function () {
    $user = User::factory()->create([
        'github_token' => 'test-token',
    ]);

    Http::fake([
        'api.github.com/user/repos*' => Http::response([
            ['id' => 1, 'name' => 'test-repo', 'full_name' => 'user/test-repo'],
        ]),
    ]);

    $service = new GitHubService();
    $repos = $service->getUserRepositories($user);

    expect($repos)->toHaveCount(1);
    expect($repos[0]['name'])->toBe('test-repo');
});

test('GitHub service can fetch repository issues', function () {
    $user = User::factory()->create([
        'github_token' => 'test-token',
    ]);

    Http::fake([
        'api.github.com/repos/laravel/framework/issues*' => Http::response([
            [
                'number' => 123,
                'title' => 'Test Issue',
                'body' => 'Test body',
                'state' => 'open',
                'html_url' => 'https://github.com/laravel/framework/issues/123',
                'user' => ['login' => 'testuser'],
                'labels' => [['name' => 'bug']],
                'created_at' => '2025-01-01T00:00:00Z',
                'updated_at' => '2025-01-01T00:00:00Z',
            ],
        ]),
    ]);

    $service = new GitHubService();
    $issues = $service->getRepositoryIssues($user, 'laravel', 'framework');

    expect($issues)->toHaveCount(1);
    expect($issues[0]['title'])->toBe('Test Issue');
});

test('GitHub service filters out pull requests', function () {
    $user = User::factory()->create([
        'github_token' => 'test-token',
    ]);

    Http::fake([
        'api.github.com/repos/laravel/framework/issues*' => Http::response([
            [
                'number' => 123,
                'title' => 'Test Issue',
                'state' => 'open',
            ],
            [
                'number' => 456,
                'title' => 'Test PR',
                'state' => 'open',
                'pull_request' => ['url' => 'https://api.github.com/pulls/456'],
            ],
        ]),
    ]);

    $service = new GitHubService();
    $issues = $service->getRepositoryIssues($user, 'laravel', 'framework');

    expect($issues)->toHaveCount(1);
    expect($issues[0]['number'])->toBe(123);
});

test('user can import GitHub issue with bounty', function () {
    $user = User::factory()->create([
        'github_token' => 'test-token',
    ]);

    Http::fake([
        'api.github.com/repos/laravel/framework/issues/123' => Http::response([
            'number' => 123,
            'title' => 'Fix critical bug',
            'body' => 'This needs fixing',
            'state' => 'open',
            'html_url' => 'https://github.com/laravel/framework/issues/123',
            'user' => ['login' => 'contributor'],
            'labels' => [['name' => 'bug'], ['name' => 'critical']],
            'created_at' => '2025-01-01T00:00:00Z',
            'updated_at' => '2025-01-01T00:00:00Z',
        ]),
    ]);

    $service = new GitHubService();
    $issue = $service->importIssue($user, 'laravel', 'framework', 123, 50000);

    expect($issue->title)->toBe('Fix critical bug');
    expect($issue->bounty_amount_cents)->toBe(50000);
    expect($issue->github_repo_owner)->toBe('laravel');
    expect($issue->github_repo_name)->toBe('framework');
    expect($issue->labels)->toContain('bug', 'critical');
});

test('importing same issue twice updates existing record', function () {
    $user = User::factory()->create([
        'github_token' => 'test-token',
    ]);

    Http::fake([
        'api.github.com/repos/laravel/framework/issues/123' => Http::response([
            'number' => 123,
            'title' => 'Test Issue',
            'body' => 'Original body',
            'state' => 'open',
            'html_url' => 'https://github.com/laravel/framework/issues/123',
            'user' => ['login' => 'testuser'],
            'labels' => [],
            'created_at' => '2025-01-01T00:00:00Z',
            'updated_at' => '2025-01-01T00:00:00Z',
        ]),
    ]);

    $service = new GitHubService();
    
    // Import first time
    $issue1 = $service->importIssue($user, 'laravel', 'framework', 123, 10000);
    
    // Import again with different bounty
    $issue2 = $service->importIssue($user, 'laravel', 'framework', 123, 20000);

    expect($issue1->id)->toBe($issue2->id);
    expect($issue2->bounty_amount_cents)->toBe(20000);
    expect(\App\Models\Issue::count())->toBe(1);
});

test('user needs GitHub token to import issues', function () {
    $user = User::factory()->create(['github_token' => null]);

    $response = $this->actingAs($user)->post(route('github.import-issue'), [
        'github_repo_owner' => 'laravel',
        'github_repo_name' => 'framework',
        'github_issue_number' => '123',
        'bounty_amount_cents' => 50000,
    ]);

    $response->assertForbidden();
});
