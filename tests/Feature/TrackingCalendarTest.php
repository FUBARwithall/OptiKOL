<?php

use App\Livewire\Dashboard\TrackingCalendar;
use App\Models\Campaign;
use App\Models\CampaignKol;
use App\Models\Content;
use App\Models\Kol;
use App\Models\User;
use Livewire\Livewire;

test('admin and specialist dashboard renders tracking calendar while kol dashboard does not', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $specialist = User::factory()->create(['role' => 'kol_specialist']);
    $kolUser = User::factory()->create(['role' => 'kol']);

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Kalender Tracking Kampanye & H+7', false);

    $this->actingAs($specialist)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Kalender Tracking Kampanye & H+7', false);

    $this->actingAs($kolUser)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Kalender Tracking Kampanye & H+7', false);
});

test('tracking calendar displays campaign dates, live content, h+7 scrape due dates, and supports filtering and navigation', function () {
    $specialist = User::factory()->create(['role' => 'kol_specialist']);
    $kol = Kol::create([
        'name' => 'Feri Calendar',
        'rate_card' => 1500000,
    ]);

    $today = now();
    $startDate = $today->copy()->startOfMonth()->addDays(4);
    $endDate = $today->copy()->startOfMonth()->addDays(20);
    $publishedDate = $today->copy()->startOfMonth()->addDays(8);
    $scrapeDueDate = $publishedDate->copy()->addDays(7);

    $campaign = Campaign::create([
        'name' => 'Torch Calendar Campaign',
        'status' => 'active',
        'budget' => 10000000,
        'start_date' => $startDate->toDateString(),
        'end_date' => $endDate->toDateString(),
        'created_by' => $specialist->id,
    ]);

    $deal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'awaiting_draft',
        'agreed_rate' => 1500000,
    ]);

    Content::create([
        'campaign_kol_id' => $deal->id,
        'platform' => 'tiktok',
        'content_url' => 'https://www.tiktok.com/@fericalendar/video/123',
        'published_at' => $publishedDate->toDateString(),
        'scrape_due_at' => $scrapeDueDate->toDateString(),
        'scrape_status' => 'pending',
    ]);

    $this->actingAs($specialist);

    $component = Livewire::test(TrackingCalendar::class)
        ->assertSee('Torch Calendar Campaign')
        ->assertSee('Live: Feri Calendar')
        ->assertSee('H+7: Feri Calendar')
        ->call('selectDate', $scrapeDueDate->toDateString())
        ->assertSee('Feri Calendar — Torch Calendar Campaign')
        ->assertSee('Scrape H+7 (PENDING)');

    // Clicking a middle date of an active campaign shows it as running in Agenda
    $midDate = $startDate->copy()->addDays(3)->toDateString();
    $component->call('selectDate', $midDate)
        ->assertSee('Torch Calendar Campaign')
        ->assertSee('Hari ke-4 dari 17');

    // Filter to campaign only
    $component->call('setTypeFilter', 'campaign')
        ->assertSet('typeFilter', 'campaign')
        ->assertSee('Torch Calendar Campaign')
        ->assertDontSee('Live: Feri Calendar')
        ->assertDontSee('H+7: Feri Calendar');

    // Navigate to next month and back to today
    $expectedNextMonth = $today->copy()->startOfMonth()->addMonth()->month;
    $component->call('nextMonth')
        ->assertSet('currentMonth', $expectedNextMonth)
        ->call('goToToday')
        ->assertSet('currentMonth', $today->month)
        ->assertSet('selectedDate', $today->toDateString());
});
