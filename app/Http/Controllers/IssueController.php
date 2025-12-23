<?php

namespace App\Http\Controllers;

use App\Http\Requests\IssueStoreRequest;
use App\Models\Issue;
use App\Services\IssueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class IssueController extends Controller
{
    public function __construct(
        protected IssueService $issueService
    ) {}

    /**
     * Display a listing of issues with bounties.
     */
    public function index(Request $request): Response
    {
        $issues = $this->issueService->getOpenBounties();

        return Inertia::render('issues/Index', [
            'issues' => $issues,
        ]);
    }

    /**
     * Show the form for creating a new issue.
     */
    public function create(): Response
    {
        return Inertia::render('issues/Create');
    }

    /**
     * Store a newly created issue in storage.
     */
    public function store(IssueStoreRequest $request): RedirectResponse
    {
        $issue = $this->issueService->createIssue(
            $request->user(),
            $request->validated()
        );

        return to_route('issues.show', $issue)
            ->with('success', 'Issue bounty created successfully!');
    }

    /**
     * Display the specified issue.
     */
    public function show(Issue $issue): Response
    {
        $issue->load('user');
        
        $schemaOrgMetadata = $this->issueService->generateSchemaOrgMetadata($issue);

        return Inertia::render('issues/Show', [
            'issue' => $issue,
            'schemaOrgMetadata' => $schemaOrgMetadata,
        ]);
    }

    /**
     * Show the form for editing the specified issue.
     */
    public function edit(Issue $issue): Response
    {
        $this->authorize('update', $issue);

        return Inertia::render('issues/Edit', [
            'issue' => $issue,
        ]);
    }

    /**
     * Update the specified issue in storage.
     */
    public function update(IssueStoreRequest $request, Issue $issue): RedirectResponse
    {
        $this->authorize('update', $issue);

        $issue->update($request->validated());

        return to_route('issues.show', $issue)
            ->with('success', 'Issue updated successfully!');
    }

    /**
     * Remove the specified issue from storage.
     */
    public function destroy(Issue $issue): RedirectResponse
    {
        $this->authorize('delete', $issue);

        $issue->delete();

        return to_route('issues.index')
            ->with('success', 'Issue deleted successfully!');
    }
}
