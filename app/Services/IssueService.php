<?php

namespace App\Services;

use App\Models\Issue;
use App\Models\User;
use Spatie\SchemaOrg\MonetaryGrant;
use Spatie\SchemaOrg\Schema;

class IssueService
{
    /**
     * Create a new issue with bounty.
     */
    public function createIssue(User $user, array $data): Issue
    {
        return Issue::create([
            'user_id' => $user->id,
            'github_issue_number' => $data['github_issue_number'],
            'github_repo_owner' => $data['github_repo_owner'],
            'github_repo_name' => $data['github_repo_name'],
            'title' => $data['title'],
            'body' => $data['body'] ?? null,
            'state' => $data['state'] ?? 'open',
            'bounty_amount_cents' => $data['bounty_amount_cents'] ?? 0,
            'github_user_login' => $data['github_user_login'] ?? null,
            'github_url' => $data['github_url'],
            'labels' => $data['labels'] ?? [],
            'github_created_at' => $data['github_created_at'] ?? now(),
            'github_updated_at' => $data['github_updated_at'] ?? now(),
        ]);
    }

    /**
     * Update bounty amount on an existing issue.
     */
    public function updateBounty(Issue $issue, int $amountInCents): Issue
    {
        $issue->update([
            'bounty_amount_cents' => $amountInCents,
        ]);

        return $issue->fresh();
    }

    /**
     * Generate Schema.org structured data for an issue.
     * 
     * This creates a MonetaryGrant schema that search engines can use
     * to display rich snippets in search results.
     */
    public function generateSchemaOrgMetadata(Issue $issue): string
    {
        $schema = Schema::monetaryGrant()
            ->name($issue->title)
            ->description($issue->body ?? '')
            ->url($issue->github_url)
            ->if($issue->hasBounty(), function (MonetaryGrant $schema) use ($issue) {
                $schema->amount(
                    Schema::monetaryAmount()
                        ->currency('USD')
                        ->value($issue->bounty_amount_dollars)
                );
            });

        // Add funding organization if available
        if ($issue->user) {
            $schema->funder(
                Schema::person()
                    ->name($issue->user->name)
            );
        }

        return $schema->toScript();
    }

    /**
     * Get all open issues with bounties, ordered by bounty amount.
     */
    public function getOpenBounties()
    {
        return Issue::query()
            ->where('state', 'open')
            ->where('bounty_amount_cents', '>', 0)
            ->orderBy('bounty_amount_cents', 'desc')
            ->with('user')
            ->get();
    }

    /**
     * Search issues by repository.
     */
    public function searchByRepository(string $owner, string $repo)
    {
        return Issue::query()
            ->where('github_repo_owner', $owner)
            ->where('github_repo_name', $repo)
            ->where('state', 'open')
            ->orderBy('bounty_amount_cents', 'desc')
            ->with('user')
            ->get();
    }
}
