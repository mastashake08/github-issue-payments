<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

class BalanceController extends Controller
{
    public function index(Request $request)
    {
        $balance = $request->user()->balance();
        $transactions = $request->user()->balanceTransactions()->take(20);

        return Inertia::render('Balance/Index', [
            'balance' => $balance,
            'transactions' => $transactions,
        ]);
    }

    public function add(Request $request)
    {
        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:500'], // Minimum $5.00
        ]);

        // Create Stripe Checkout Session for adding funds
        $checkout = $request->user()
            ->newSubscription('default', 'price_id') // You'll configure this
            ->checkout([
                'success_url' => route('balance.success') . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('balance.index'),
                'mode' => 'payment',
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'usd',
                        'product_data' => [
                            'name' => 'Add Funds to Balance',
                        ],
                        'unit_amount' => $validated['amount'],
                    ],
                    'quantity' => 1,
                ]],
            ]);

        return response()->json([
            'url' => $checkout->url,
        ]);
    }

    public function success(Request $request)
    {
        $sessionId = $request->get('session_id');

        if (!$sessionId) {
            return redirect()->route('balance.index');
        }

        // Stripe webhook will handle crediting the balance
        return redirect()->route('balance.index')->with('success', 'Funds added successfully!');
    }
}
