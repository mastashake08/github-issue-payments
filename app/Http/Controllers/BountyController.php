<?php

namespace App\Http\Controllers;

use App\Models\Bounty;
use App\Models\Issue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class BountyController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'issue_id' => ['required', 'exists:issues,id'],
            'amount' => ['required', 'integer', 'min:100'], // Minimum $1.00
        ]);

        $issue = Issue::findOrFail($validated['issue_id']);
        
        // Verify user owns the repository
        if ($issue->repository->owner_id !== $request->user()->id) {
            abort(403, 'You can only create bounties for your own repositories.');
        }

        $amountCents = $validated['amount'];
        $serviceFee = 100; // $1.00
        $totalAmount = $amountCents + $serviceFee;

        // Check user balance
        $userBalance = $request->user()->balance();
        
        if ($userBalance < $totalAmount) {
            throw ValidationException::withMessages([
                'balance' => 'Insufficient balance. You need $' . number_format($totalAmount / 100, 2) . ' but have $' . number_format($userBalance / 100, 2),
            ]);
        }

        DB::transaction(function () use ($request, $issue, $amountCents, $serviceFee, $totalAmount) {
            // Deduct from balance
            $request->user()->deductBalance($totalAmount);

            // Create bounty
            Bounty::create([
                'issue_id' => $issue->id,
                'creator_id' => $request->user()->id,
                'amount_cents' => $amountCents,
                'service_fee_cents' => $serviceFee,
                'status' => 'open',
            ]);
        });

        return redirect()->back()->with('success', 'Bounty created successfully!');
    }

    public function index()
    {
        $bounties = Bounty::with(['issue.repository', 'creator'])
            ->where('creator_id', auth()->id())
            ->latest()
            ->paginate(20);

        return Inertia::render('Bounty/Index', [
            'bounties' => $bounties,
        ]);
    }

    public function show(Bounty $bounty)
    {
        $bounty->load(['issue.repository', 'creator', 'claimedBy']);

        return Inertia::render('Bounty/Show', [
            'bounty' => $bounty,
        ]);
    }
}
