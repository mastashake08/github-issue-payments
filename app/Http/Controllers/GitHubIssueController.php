<?php

namespace App\Http\Controllers;

use App\Services\GitHubService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class GitHubIssueController extends Controller
{
    public function __construct(
        protected GitHubService $githubService
    ) {}

    public function create(Request $request)
    {
        $user = $request->user();

        if (!$user->github_token) {
            return redirect()->route('dashboard')
                ->with('error', 'Please connect your GitHub account first.');
        }

        try {
            $repositories = $this->githubService->getUserRepositories($user);
        } catch (\Exception $e) {
            Log::error('Failed to fetch repositories: ' . $e->getMessage());
            $repositories = [];
        }

        return Inertia::render('github/CreateIssue', [
            'repositories' => $repositories,
            'hasGithubAccount' => !empty($user->github_token),
        ]);
    }

    public function fetchLabels(Request $request)
    {
        $validated = $request->validate([
            'owner' => ['required', 'string'],
            'repo' => ['required', 'string'],
        ]);

        $user = $request->user();

        try {
            $labels = $this->githubService->getRepositoryLabels(
                $user,
                $validated['owner'],
                $validated['repo']
            );

            return response()->json([
                'success' => true,
                'labels' => $labels,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to fetch labels: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch labels',
            ], 500);
        }
    }

    public function fetchCollaborators(Request $request)
    {
        $validated = $request->validate([
            'owner' => ['required', 'string'],
            'repo' => ['required', 'string'],
        ]);

        $user = $request->user();

        try {
            $collaborators = $this->githubService->getRepositoryCollaborators(
                $user,
                $validated['owner'],
                $validated['repo']
            );

            return response()->json([
                'success' => true,
                'collaborators' => $collaborators,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to fetch collaborators: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'collaborators' => [],
            ]);
        }
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'owner' => ['required', 'string'],
            'repo' => ['required', 'string'],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string'],
            'labels' => ['nullable', 'array'],
            'labels.*' => ['string'],
            'assignees' => ['nullable', 'array'],
            'assignees.*' => ['string'],
            'bounty_amount_cents' => ['nullable', 'integer', 'min:0'],
        ]);

        $user = $request->user();

        try {
            // Create issue on GitHub
            $githubIssue = $this->githubService->createIssue(
                $user,
                $validated['owner'],
                $validated['repo'],
                $validated['title'],
                $validated['body'] ?? '',
                $validated['labels'] ?? [],
                $validated['assignees'] ?? []
            );

            // Import the issue locally
            $issue = $this->githubService->importIssue(
                $user,
                $validated['owner'],
                $validated['repo'],
                $githubIssue['number'],
                $validated['bounty_amount_cents'] ?? 0
            );

            // If bounty amount specified, create bounty
            if (isset($validated['bounty_amount_cents']) && $validated['bounty_amount_cents'] > 0) {
                $amountCents = $validated['bounty_amount_cents'];
                $serviceFee = 100; // $1.00
                $totalAmount = $amountCents + $serviceFee;

                // Check user balance
                if ($user->balance() < $totalAmount) {
                    return redirect()->back()->with('error', 
                        'Insufficient balance. Please add funds before creating a bounty.'
                    );
                }

                // Create bounty
                \App\Models\Bounty::create([
                    'issue_id' => $issue->id,
                    'creator_id' => $user->id,
                    'amount_cents' => $amountCents,
                    'service_fee_cents' => $serviceFee,
                    'status' => 'open',
                ]);

                // Deduct from balance
                $user->deductBalance($totalAmount);
            }

            return redirect()->route('issues.show', $issue)
                ->with('success', 'Issue created successfully on GitHub!');
        } catch (\Exception $e) {
            Log::error('Failed to create GitHub issue: ' . $e->getMessage());
            return redirect()->back()
                ->with('error', 'Failed to create issue: ' . $e->getMessage())
                ->withInput();
        }
    }
}
