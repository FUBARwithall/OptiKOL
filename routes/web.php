<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified', 'role'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth', 'role'])
    ->name('profile');

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('kols/approvals', \App\Livewire\Kols\Approvals::class)->name('kols.approvals');
    Route::get('settings', \App\Livewire\Settings\Index::class)->name('settings.index');
});

Route::middleware(['auth', 'role:admin,kol_specialist'])->group(function () {
    Route::get('kols', \App\Livewire\Kols\Index::class)->name('kols.index');
    Route::redirect('kols/calculator', '/kols')->name('kols.calculator');
    Route::get('kols/{kolId}', \App\Livewire\Kols\Show::class)->name('kols.show');
    Route::get('personas', \App\Livewire\Personas\Index::class)->name('personas.index');
    Route::get('products', \App\Livewire\Products\Index::class)->name('products.index');
    Route::get('campaigns', \App\Livewire\Campaigns\Index::class)->name('campaigns.index');
    Route::get('campaigns/pipeline', \App\Livewire\Campaigns\Pipeline::class)->name('campaigns.pipeline');
    Route::get('campaigns/broadcast', \App\Livewire\Campaigns\Broadcast::class)->name('campaigns.broadcast');
    Route::get('campaigns/{campaignId}', \App\Livewire\Campaigns\Show::class)->name('campaigns.show');
    Route::get('videos/reviews', \App\Livewire\Videos\ReviewIndex::class)->name('videos.reviews');
    Route::get('videos/reviews/{submissionId}', \App\Livewire\Videos\ReviewShow::class)->name('videos.reviews.show');
    Route::get('videos/tracker', \App\Livewire\Videos\TrackerIndex::class)->name('videos.tracker');
    Route::get('analytics/llm-audit', \App\Livewire\Analytics\LlmAuditIndex::class)->name('analytics.llm-audit');
    Route::get('messages', \App\Livewire\Messages\Inbox::class)->name('messages.index');
});

Route::middleware(['auth', 'role:kol'])->prefix('portal')->name('portal.')->group(function () {
    Route::get('deliverables', \App\Livewire\Portal\Deliverables::class)->name('deliverables');
    Route::get('submissions', \App\Livewire\Portal\Submissions::class)->name('submissions');
    Route::get('revisions', \App\Livewire\Portal\Revisions::class)->name('revisions');
    Route::get('messages', \App\Livewire\Portal\Messages::class)->name('messages');
    Route::get('profile', \App\Livewire\Portal\Profile::class)->name('profile');
});

require __DIR__.'/auth.php';
