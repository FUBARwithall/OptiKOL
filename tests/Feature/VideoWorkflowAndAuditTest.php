<?php

use App\Livewire\Analytics\LlmAuditIndex;
use App\Livewire\Videos\ReviewIndex;
use App\Models\User;
use Livewire\Livewire;

test('authenticated user can view video review drafts page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('videos.reviews'))
        ->assertOk()
        ->assertSee('Review Draft Video KOL');
});

test('authenticated user can view llm content audit page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('analytics.llm-audit'))
        ->assertOk()
        ->assertSee('LLM Content Audit');
});

test('review index livewire component initializes correctly', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(ReviewIndex::class)
        ->assertStatus(200)
        ->assertSet('statusFilter', 'all');
});

test('llm audit index livewire component initializes correctly', function () {
    $user = User::factory()->create();

    Livewire::actingAs($user)
        ->test(LlmAuditIndex::class)
        ->assertStatus(200)
        ->assertSet('platformFilter', 'all');
});
