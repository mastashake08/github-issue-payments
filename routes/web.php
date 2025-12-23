<?php

use App\Http\Controllers\Auth\GitHubController;
use App\Http\Controllers\IssueController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canRegister' => Features::enabled(Features::registration()),
    ]);
})->name('home');

Route::get('dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// GitHub OAuth routes
Route::get('auth/github', [GitHubController::class, 'redirect'])->name('github.redirect');
Route::get('auth/github/callback', [GitHubController::class, 'callback'])->name('github.callback');
Route::post('auth/github/disconnect', [GitHubController::class, 'disconnect'])
    ->middleware('auth')
    ->name('github.disconnect');

// Issue routes
Route::get('issues', [IssueController::class, 'index'])->name('issues.index');
Route::get('issues/{issue}', [IssueController::class, 'show'])->name('issues.show');

Route::middleware('auth')->group(function () {
    Route::get('issues/create', [IssueController::class, 'create'])->name('issues.create');
    Route::post('issues', [IssueController::class, 'store'])->name('issues.store');
    Route::get('issues/{issue}/edit', [IssueController::class, 'edit'])->name('issues.edit');
    Route::patch('issues/{issue}', [IssueController::class, 'update'])->name('issues.update');
    Route::delete('issues/{issue}', [IssueController::class, 'destroy'])->name('issues.destroy');
    
    // GitHub import routes
    Route::get('github/import', [\App\Http\Controllers\GitHubImportController::class, 'index'])->name('github.import');
    Route::post('github/import/fetch-issues', [\App\Http\Controllers\GitHubImportController::class, 'fetchIssues'])->name('github.fetch-issues');
    Route::post('github/import/issue', [\App\Http\Controllers\GitHubImportController::class, 'importIssue'])->name('github.import-issue');
    Route::post('github/import/sync', [\App\Http\Controllers\GitHubImportController::class, 'syncRepository'])->name('github.sync-repository');

    // GitHub issue creation routes
    Route::get('github/issues/create', [\App\Http\Controllers\GitHubIssueController::class, 'create'])->name('github.issues.create');
    Route::post('github/issues', [\App\Http\Controllers\GitHubIssueController::class, 'store'])->name('github.issues.store');
    Route::post('github/issues/fetch-labels', [\App\Http\Controllers\GitHubIssueController::class, 'fetchLabels'])->name('github.issues.fetch-labels');
    Route::post('github/issues/fetch-collaborators', [\App\Http\Controllers\GitHubIssueController::class, 'fetchCollaborators'])->name('github.issues.fetch-collaborators');

    // Bounty routes
    Route::get('bounties', [\App\Http\Controllers\BountyController::class, 'index'])->name('bounties.index');
    Route::post('bounties', [\App\Http\Controllers\BountyController::class, 'store'])->name('bounties.store');
    Route::get('bounties/{bounty}', [\App\Http\Controllers\BountyController::class, 'show'])->name('bounties.show');

    // Balance routes
    Route::get('balance', [\App\Http\Controllers\BalanceController::class, 'index'])->name('balance.index');
    Route::post('balance/add', [\App\Http\Controllers\BalanceController::class, 'add'])->name('balance.add');
    Route::get('balance/success', [\App\Http\Controllers\BalanceController::class, 'success'])->name('balance.success');

    // Billing routes
    Route::get('billing/invoices', [\App\Http\Controllers\BillingController::class, 'invoices'])->name('billing.invoices');
    Route::get('billing/portal', [\App\Http\Controllers\BillingController::class, 'portal'])->name('billing.portal');
    Route::get('billing/invoices/{invoice}', [\App\Http\Controllers\BillingController::class, 'downloadInvoice'])->name('billing.invoice.download');
});

// GitHub Webhook (no auth middleware)
Route::post('webhooks/github', [\App\Http\Controllers\GitHubWebhookController::class, 'handle'])->name('webhooks.github');

require __DIR__.'/settings.php';
