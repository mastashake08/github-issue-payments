<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportIssueRequest;
use App\Services\GitHubService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GitHubImportController extends Controller
{
    public function __construct(
        protected GitHubService $githubService
    ) {}

    /**
     * Show the import issues page.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        // Fetch user's repositories if they have GitHub connected
        $repositories = [];
        if ($user->hasGithubAccount()) {
            try {
                $repositories = $this->githubService->getUserRepositories($user);
            } catch (\Exception $e) {
                session()->flash('error', 'Failed to fetch repositories from GitHub');
            }
        }

        return Inertia::render('github/Import', [
            'repositories' => $repositories,
            'hasGithubAccount' => $user->hasGithubAccount(),
        ]);
    }

    /**
     * Fetch issues for a specific repository.
     */
    public function fetchIssues(Request $request): JsonResponse
    {
        $request->validate([
            'owner' => 'required|string',
            'repo' => 'required|string',
        ]);

        $user = $request->user();

        if (!$user->hasGithubAccount()) {
            return response()->json([
                'success' => false,
                'error' => 'GitHub account not connected',
            ], 403);
        }

        try {
            $issues = $this->githubService->getRepositoryIssues(
                $user,
                $request->owner,
                $request->repo
            );

            return response()->json([
                'success' => true,
                'issues' => $issues,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Import a single issue with a bounty.
     */
    public function importIssue(ImportIssueRequest $request): RedirectResponse
    {
        $user = $request->user();

        if (!$user->hasGithubAccount()) {
            return back()->with('error', 'You need to connect your GitHub account first');
        }

        try {
            $issue = $this->githubService->importIssue(
                $user,
                $request->github_repo_owner,
                $request->github_repo_name,
                (int) $request->github_issue_number,
                $request->bounty_amount_cents
            );

            return to_route('issues.show', $issue)
                ->with('success', 'Issue imported successfully with bounty!');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to import issue: ' . $e->getMessage());
        }
    }

    /**
     * Sync multiple issues from a repository.
     */
    public function syncRepository(Request $request): RedirectResponse
    {
        $request->validate([
            'owner' => 'required|string',
            'repo' => 'required|string',
            'issue_numbers' => 'nullable|array',
            'issue_numbers.*' => 'integer',
            'default_bounty' => 'nullable|integer|min:0',
        ]);

        $user = $request->user();

        if (!$user->hasGithubAccount()) {
            return back()->with('error', 'You need to connect your GitHub account first');
        }

        try {
            $imported = $this->githubService->syncRepositoryIssues(
                $user,
                $request->owner,
                $request->repo,
                $request->issue_numbers ?? [],
                $request->default_bounty ?? 0
            );

            return to_route('issues.index')
                ->with('success', 'Successfully imported ' . count($imported) . ' issues!');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to sync issues: ' . $e->getMessage());
        }
    }
}
