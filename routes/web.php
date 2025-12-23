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

Route::get('dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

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
});

require __DIR__.'/settings.php';
