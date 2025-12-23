<?php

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

// Issue routes
Route::get('issues', [IssueController::class, 'index'])->name('issues.index');
Route::get('issues/{issue}', [IssueController::class, 'show'])->name('issues.show');

Route::middleware('auth')->group(function () {
    Route::get('issues/create', [IssueController::class, 'create'])->name('issues.create');
    Route::post('issues', [IssueController::class, 'store'])->name('issues.store');
    Route::get('issues/{issue}/edit', [IssueController::class, 'edit'])->name('issues.edit');
    Route::patch('issues/{issue}', [IssueController::class, 'update'])->name('issues.update');
    Route::delete('issues/{issue}', [IssueController::class, 'destroy'])->name('issues.destroy');
});

require __DIR__.'/settings.php';
