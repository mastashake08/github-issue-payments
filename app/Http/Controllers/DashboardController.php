<?php

namespace App\Http\Controllers;

use App\Models\Bounty;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Get statistics
        $stats = [
            'total_bounties' => Bounty::count(),
            'open_bounties' => Bounty::open()->count(),
            'total_value' => Bounty::open()->sum('amount_cents'),
            'my_bounties' => Bounty::where('creator_id', $user->id)->count(),
        ];

        // Get recent open bounties
        $bounties = Bounty::with(['issue.repository', 'creator'])
            ->open()
            ->latest()
            ->take(10)
            ->get()
            ->map(function ($bounty) {
                $repository = $bounty->issue->repository 
                    ? $bounty->issue->repository->full_name 
                    : "{$bounty->issue->github_repo_owner}/{$bounty->issue->github_repo_name}";

                return [
                    'id' => $bounty->id,
                    'title' => $bounty->issue->title,
                    'repository' => $repository,
                    'amount_cents' => $bounty->amount_cents,
                    'amount_dollars' => $bounty->amount_dollars,
                    'created_at' => $bounty->created_at->diffForHumans(),
                    'creator' => [
                        'name' => $bounty->creator->name,
                        'github_username' => $bounty->creator->github_username,
                    ],
                    'labels' => $bounty->issue->labels ?? [],
                    'github_url' => $bounty->issue->github_url,
                ];
            });

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'recentBounties' => $bounties,
        ]);
    }
}
