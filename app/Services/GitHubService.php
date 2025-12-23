<?php

namespace App\Services;

use App\Models\Issue;
use App\Models\User;
use Illuminate\Support\Facades\Http;

class GitHubService
{
    protected string $apiUrl = 'https://api.github.com';

    /**
     * Fetch user's repositories from GitHub.
     */
    public function getUserRepositories(User $user, int $perPage = 100): array
    {
        $response = Http::withToken($user->github_token)
            ->get("{$this->apiUrl}/user/repos", [
                'per_page' => $perPage,
                'sort' => 'updated',
                'affiliation' => 'owner,collaborator',
            ]);

        if ($response->failed()) {
            throw new \Exception('Failed to fetch repositories from GitHub: ' . $response->body());
        }

        return $response->json();
    }

    /**
     * Fetch issues for a specific repository.
     */
    public function getRepositoryIssues(User $user, string $owner, string $repo, string $state = 'open'): array
    {
        $response = Http::withToken($user->github_token)
            ->get("{$this->apiUrl}/repos/{$owner}/{$repo}/issues", [
                'state' => $state,
                'per_page' => 100,
            ]);

        if ($response->failed()) {
            throw new \Exception('Failed to fetch issues from GitHub: ' . $response->body());
        }

        // Filter out pull requests (GitHub API returns both)
        return collect($response->json())
            ->filter(fn ($issue) => !isset($issue['pull_request']))
            ->values()
            ->toArray();
    }

    /**
     * Fetch a single issue from GitHub.
     */
    public function getIssue(User $user, string $owner, string $repo, int $issueNumber): array
    {
        $response = Http::withToken($user->github_token)
            ->get("{$this->apiUrl}/repos/{$owner}/{$repo}/issues/{$issueNumber}");

        if ($response->failed()) {
            throw new \Exception('Failed to fetch issue from GitHub: ' . $response->body());
        }

        return $response->json();
    }

    /**
     * Import an issue from GitHub and create a local Issue with bounty.
     */
    public function importIssue(
        User $user,
        string $owner,
        string $repo,
        int $issueNumber,
        int $bountyAmountCents = 0
    ): Issue {
        $githubIssue = $this->getIssue($user, $owner, $repo, $issueNumber);

        return Issue::updateOrCreate(
            [
                'github_repo_owner' => $owner,
                'github_repo_name' => $repo,
                'github_issue_number' => (string) $issueNumber,
            ],
            [
                'user_id' => $user->id,
                'title' => $githubIssue['title'],
                'body' => $githubIssue['body'],
                'state' => $githubIssue['state'],
                'bounty_amount_cents' => $bountyAmountCents,
                'github_user_login' => $githubIssue['user']['login'] ?? null,
                'github_url' => $githubIssue['html_url'],
                'labels' => collect($githubIssue['labels'] ?? [])->pluck('name')->toArray(),
                'github_created_at' => $githubIssue['created_at'],
                'github_updated_at' => $githubIssue['updated_at'],
            ]
        );
    }

    /**
     * Sync multiple issues from a repository.
     */
    public function syncRepositoryIssues(
        User $user,
        string $owner,
        string $repo,
        array $issueNumbers = [],
        int $defaultBounty = 0
    ): array {
        $imported = [];
        
        // If no specific issues provided, fetch all open issues
        if (empty($issueNumbers)) {
            $issues = $this->getRepositoryIssues($user, $owner, $repo);
            $issueNumbers = collect($issues)->pluck('number')->toArray();
        }

        foreach ($issueNumbers as $issueNumber) {
            try {
                $imported[] = $this->importIssue($user, $owner, $repo, $issueNumber, $defaultBounty);
            } catch (\Exception $e) {
                // Log error but continue with other issues
                \Log::error("Failed to import issue {$owner}/{$repo}#{$issueNumber}: " . $e->getMessage());
            }
        }

        return $imported;
    }

    /**
     * Verify that the user has access to a repository.
     */
    public function verifyRepositoryAccess(User $user, string $owner, string $repo): bool
    {
        $response = Http::withToken($user->github_token)
            ->get("{$this->apiUrl}/repos/{$owner}/{$repo}");

        return $response->successful();
    }

    /**
     * Get authenticated user's GitHub profile.
     */
    public function getUserProfile(string $token): array
    {
        $response = Http::withToken($token)
            ->get("{$this->apiUrl}/user");

        if ($response->failed()) {
            throw new \Exception('Failed to fetch user profile from GitHub');
        }

        return $response->json();
    }

    /**
     * Fetch available labels for a repository.
     */
    public function getRepositoryLabels(User $user, string $owner, string $repo): array
    {
        $response = Http::withToken($user->github_token)
            ->get("{$this->apiUrl}/repos/{$owner}/{$repo}/labels");

        if ($response->failed()) {
            throw new \Exception('Failed to fetch labels from GitHub: ' . $response->body());
        }

        return $response->json();
    }

    /**
     * Create a new issue in a GitHub repository.
     */
    public function createIssue(
        User $user,
        string $owner,
        string $repo,
        string $title,
        string $body = '',
        array $labels = [],
        array $assignees = []
    ): array {
        $data = [
            'title' => $title,
            'body' => $body,
        ];

        if (!empty($labels)) {
            $data['labels'] = $labels;
        }

        if (!empty($assignees)) {
            $data['assignees'] = $assignees;
        }

        $response = Http::withToken($user->github_token)
            ->post("{$this->apiUrl}/repos/{$owner}/{$repo}/issues", $data);

        if ($response->failed()) {
            throw new \Exception('Failed to create issue on GitHub: ' . $response->body());
        }

        return $response->json();
    }

    /**
     * Get repository collaborators (for assignee selection).
     */
    public function getRepositoryCollaborators(User $user, string $owner, string $repo): array
    {
        $response = Http::withToken($user->github_token)
            ->get("{$this->apiUrl}/repos/{$owner}/{$repo}/collaborators");

        if ($response->failed()) {
            // Return empty array if no access (might be public repo)
            return [];
        }

        return $response->json();
    }
}
