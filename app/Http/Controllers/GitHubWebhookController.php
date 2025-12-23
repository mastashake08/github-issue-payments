<?php

namespace App\Http\Controllers;

use App\Models\GitHubWebhook;
use App\Models\Repository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class GitHubWebhookController extends Controller
{
    public function handle(Request $request)
    {
        // Verify GitHub signature
        $signature = $request->header('X-Hub-Signature-256');
        $event = $request->header('X-GitHub-Event');
        $deliveryId = $request->header('X-GitHub-Delivery');
        
        if (!$this->verifySignature($request, $signature)) {
            Log::warning('Invalid GitHub webhook signature', ['delivery_id' => $deliveryId]);
            return response()->json(['error' => 'Invalid signature'], 401);
        }

        // Store webhook for processing
        $payload = $request->all();
        $repository = null;

        if (isset($payload['repository'])) {
            $repository = Repository::where('github_id', $payload['repository']['id'])->first();
        }

        $webhook = GitHubWebhook::create([
            'repository_id' => $repository?->id,
            'event_type' => $event,
            'action' => $payload['action'] ?? null,
            'github_delivery_id' => $deliveryId,
            'payload' => $payload,
        ]);

        // Process webhook based on event type
        try {
            $this->processWebhook($webhook);
            $webhook->markAsProcessed();
        } catch (\Exception $e) {
            Log::error('GitHub webhook processing failed', [
                'webhook_id' => $webhook->id,
                'error' => $e->getMessage(),
            ]);
            $webhook->markAsFailed($e->getMessage());
        }

        return response()->json(['status' => 'received']);
    }

    protected function verifySignature(Request $request, ?string $signature): bool
    {
        if (!$signature) {
            return false;
        }

        $payload = $request->getContent();
        $secret = config('services.github.webhook_secret');

        if (!$secret) {
            Log::warning('GitHub webhook secret not configured');
            return false;
        }

        $expectedSignature = 'sha256=' . hash_hmac('sha256', $payload, $secret);

        return hash_equals($expectedSignature, $signature);
    }

    protected function processWebhook(GitHubWebhook $webhook): void
    {
        $payload = $webhook->payload;

        match ($webhook->event_type) {
            'issues' => $this->handleIssueEvent($webhook, $payload),
            'pull_request' => $this->handlePullRequestEvent($webhook, $payload),
            'issue_comment' => $this->handleCommentEvent($webhook, $payload),
            default => Log::info('Unhandled webhook event type: ' . $webhook->event_type),
        };
    }

    protected function handleIssueEvent(GitHubWebhook $webhook, array $payload): void
    {
        $action = $payload['action'];
        $issue = $payload['issue'];

        Log::info("GitHub issue {$action}", [
            'issue_number' => $issue['number'],
            'repository' => $webhook->repository?->full_name,
        ]);

        // Handle issue closed - check if bounty should be marked as completed
        if ($action === 'closed' && $webhook->repository) {
            $this->handleIssueClosed($webhook->repository, $issue);
        }
    }

    protected function handlePullRequestEvent(GitHubWebhook $webhook, array $payload): void
    {
        $action = $payload['action'];
        $pullRequest = $payload['pull_request'];

        Log::info("GitHub PR {$action}", [
            'pr_number' => $pullRequest['number'],
            'repository' => $webhook->repository?->full_name,
        ]);

        // Check if PR closes any issues with bounties
        if ($action === 'closed' && $pullRequest['merged']) {
            $this->checkPRForBountyIssues($webhook, $pullRequest);
        }
    }

    protected function handleCommentEvent(GitHubWebhook $webhook, array $payload): void
    {
        // Handle comments for bounty claims, disputes, etc.
        Log::info('GitHub comment created', [
            'issue_number' => $payload['issue']['number'] ?? null,
        ]);
    }

    protected function handleIssueClosed(Repository $repository, array $issueData): void
    {
        // Find issue and bounty, trigger completion workflow
        // This will be expanded with actual bounty completion logic
    }

    protected function checkPRForBountyIssues(GitHubWebhook $webhook, array $pullRequest): void
    {
        // Parse PR body for "fixes #123" patterns
        // Link closed issues to PR author for bounty claim
    }
}
