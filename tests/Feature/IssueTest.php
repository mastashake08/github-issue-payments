<?php

use App\Models\Issue;
use App\Models\User;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

test('authenticated user can create an issue with bounty', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('issues.store'), [
        'github_issue_number' => '123',
        'github_repo_owner' => 'laravel',
        'github_repo_name' => 'framework',
        'title' => 'Fix critical bug',
        'body' => 'This is a critical bug that needs fixing.',
        'bounty_amount_cents' => 50000, // $500
        'github_user_login' => 'contributor',
        'github_url' => 'https://github.com/laravel/framework/issues/123',
        'labels' => ['bug', 'critical'],
    ]);

    $response->assertRedirect();
    
    expect(Issue::count())->toBe(1);
    
    $issue = Issue::first();
    expect($issue->title)->toBe('Fix critical bug');
    expect($issue->bounty_amount_cents)->toBe(50000);
    expect($issue->user_id)->toBe($user->id);
    expect($issue->hasBounty())->toBeTrue();
});

test('issue can be created without a bounty', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('issues.store'), [
        'github_issue_number' => '456',
        'github_repo_owner' => 'laravel',
        'github_repo_name' => 'framework',
        'title' => 'Documentation improvement',
        'body' => 'Update the docs.',
        'bounty_amount_cents' => 0,
        'github_user_login' => 'docs-writer',
        'github_url' => 'https://github.com/laravel/framework/issues/456',
    ]);

    $response->assertRedirect();
    
    $issue = Issue::first();
    expect($issue->hasBounty())->toBeFalse();
});

test('issue generates schema.org metadata for rich snippets', function () {
    $user = User::factory()->create();
    $issue = Issue::factory()->create([
        'user_id' => $user->id,
        'title' => 'Add new feature',
        'bounty_amount_cents' => 100000, // $1000
    ]);

    $response = $this->get(route('issues.show', $issue));

    $response->assertStatus(200);
    
    // Check that the response contains schema.org metadata
    $response->assertSee('application/ld+json', false);
    $response->assertSee('MonetaryGrant', false);
    $response->assertSee('Add new feature', false);
    $response->assertSee('1000', false); // Dollar amount
});

test('guests cannot create issues', function () {
    $response = $this->post(route('issues.store'), [
        'title' => 'Test',
        'github_issue_number' => '789',
        'github_repo_owner' => 'test',
        'github_repo_name' => 'repo',
        'github_url' => 'https://github.com/test/repo/issues/789',
    ]);

    $response->assertRedirect(route('login'));
    expect(Issue::count())->toBe(0);
});

test('issue validates required fields', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('issues.store'), [
        // Missing required fields
    ]);

    $response->assertSessionHasErrors(['title', 'github_issue_number', 'github_repo_owner', 'github_repo_name', 'github_url']);
});

test('bounty amount must be non-negative', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('issues.store'), [
        'github_issue_number' => '999',
        'github_repo_owner' => 'test',
        'github_repo_name' => 'repo',
        'title' => 'Test',
        'bounty_amount_cents' => -5000, // Negative amount
        'github_url' => 'https://github.com/test/repo/issues/999',
    ]);

    $response->assertSessionHasErrors(['bounty_amount_cents']);
});

test('issue calculates bounty amount in dollars correctly', function () {
    $issue = Issue::factory()->create([
        'bounty_amount_cents' => 75000, // $750
    ]);

    expect($issue->bounty_amount_dollars)->toBe(750.0);
});

test('issue returns correct repository full name', function () {
    $issue = Issue::factory()->create([
        'github_repo_owner' => 'laravel',
        'github_repo_name' => 'framework',
    ]);

    expect($issue->repository_full_name)->toBe('laravel/framework');
});
