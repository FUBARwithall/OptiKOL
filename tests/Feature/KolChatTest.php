<?php

use App\Livewire\Campaigns\Broadcast;
use App\Livewire\Messages\Inbox;
use App\Livewire\Portal\Messages as PortalMessages;
use App\Models\Campaign;
use App\Models\CampaignKol;
use App\Models\Kol;
use App\Models\KolMessage;
use App\Models\User;
use App\Services\KolChatService;
use Livewire\Livewire;

test('specialist can send general and campaign-contextualized messages and kol reads and filters them in portal', function () {
    $specialist = User::factory()->create(['role' => 'kol_specialist', 'name' => 'Sandi Specialist']);
    $kolUser = User::factory()->create([
        'role' => 'kol',
        'name' => 'Akun Portal Rina',
        'approval_status' => 'approved',
    ]);
    $kol = Kol::create([
        'user_id' => $kolUser->id,
        'name' => 'Rina Creator',
        'phone' => '081234567890',
        'rate_card' => 2500000,
        'is_active' => true,
    ]);
    $campaign = Campaign::create([
        'name' => 'Launch Serum 2026',
        'status' => 'active',
        'budget' => 10000000,
        'created_by' => $specialist->id,
    ]);
    $deal = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kol->id,
        'deal_status' => 'contacted',
        'agreed_rate' => 2500000,
    ]);

    $chatService = app(KolChatService::class);

    // 1. Specialist sends a message in Personal Chat room and a separate message in Campaign room
    $this->actingAs($specialist);

    Livewire::test(Inbox::class, ['kolId' => $kol->id])
        ->call('selectRoom', 'personal')
        ->set('messageBody', 'Halo Rina, ini pesan personal dulu ya.')
        ->call('sendMessage')
        ->assertHasNoErrors()
        ->call('selectRoom', $deal->id)
        ->set('messageBody', 'Ini arahan khusus untuk Launch Serum 2026.')
        ->call('sendMessage')
        ->assertHasNoErrors();

    expect(KolMessage::where('kol_id', $kol->id)->count())->toBe(2);
    expect($chatService->unreadCountForKol($kol))->toBe(2);
    expect($chatService->unreadCountForTeam())->toBe(0);

    // 2. KOL opens Portal Messages (defaults to Personal Chat room -> only marks Personal Chat read!)
    $this->actingAs($kolUser);

    $portal = Livewire::test(PortalMessages::class)
        ->assertSee('Halo Rina, ini pesan personal dulu ya.')
        ->assertViewHas('messages', fn ($msgs) => $msgs->count() === 1 && $msgs->first()->campaign_kol_id === null)
        ->assertSee('Launch Serum 2026');

    // Campaign room message is still unread until KOL opens that room
    expect($chatService->unreadCountForKol($kol))->toBe(1);

    // Switch to Campaign room -> sees only campaign message in thread, marks it read, and replies inside that room
    $portal->call('selectRoom', $deal->id)
        ->assertSee('Ini arahan khusus untuk Launch Serum 2026.')
        ->assertViewHas('messages', fn ($msgs) => $msgs->count() === 1 && $msgs->first()->campaign_kol_id === $deal->id)
        ->set('messageBody', 'Siap kak, sudah aku baca semua!')
        ->call('sendMessage')
        ->assertHasNoErrors();

    expect($chatService->unreadCountForKol($kol))->toBe(0);
    expect($chatService->unreadCountForTeam())->toBe(1);

    // Verify KOL's reply was automatically saved inside the Campaign room
    $reply = KolMessage::where('kol_id', $kol->id)->latest('created_at')->first();
    expect($reply->campaign_kol_id)->toBe($deal->id);

    // 3. Specialist opens Inbox in Campaign room -> unreadCountForTeam drops to 0 and sees reply
    $this->actingAs($specialist);

    Livewire::test(Inbox::class, ['kolId' => $kol->id, 'dealId' => $deal->id])
        ->assertSee('Siap kak, sudah aku baca semua!');

    expect($chatService->unreadCountForTeam())->toBe(0);
});

test('broadcast can deliver SoW via internal chat singly and in bulk without phone', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $kolNoPhone = Kol::create([
        'name' => 'KOL Tanpa Nomor',
        'phone' => null,
        'rate_card' => 1500000,
        'is_active' => true,
    ]);
    $kolTwo = Kol::create([
        'name' => 'KOL Kedua',
        'phone' => '081999888777',
        'rate_card' => 2000000,
        'is_active' => true,
    ]);

    $campaign = Campaign::create([
        'name' => 'Campaign Internal Broadcast',
        'status' => 'active',
        'budget' => 10000000,
        'created_by' => $admin->id,
    ]);

    $deal1 = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kolNoPhone->id,
        'deal_status' => 'deal_agreed',
        'agreed_rate' => 1500000,
    ]);
    $deal2 = CampaignKol::create([
        'campaign_id' => $campaign->id,
        'kol_id' => $kolTwo->id,
        'deal_status' => 'deal_agreed',
        'agreed_rate' => 2000000,
    ]);

    $this->actingAs($admin);

    // Single internal send
    Livewire::test(Broadcast::class, ['campaignId' => $campaign->id])
        ->call('sendSingleInternal', $deal1->id)
        ->assertHasNoErrors();

    $msg1 = KolMessage::where('kol_id', $kolNoPhone->id)->first();
    expect($msg1)->not->toBeNull();
    expect($msg1->message_type)->toBe('sow_broadcast');
    expect($msg1->campaign_kol_id)->toBe($deal1->id);
    expect($deal1->fresh()->sow_sent_at)->not->toBeNull();

    // Bulk internal send
    Livewire::test(Broadcast::class, ['campaignId' => $campaign->id])
        ->set('selectedKols', [$deal1->id, $deal2->id])
        ->call('sendBulkInternal')
        ->assertHasNoErrors();

    expect(KolMessage::where('kol_id', $kolTwo->id)->where('message_type', 'sow_broadcast')->exists())->toBeTrue();
    expect($deal2->fresh()->sow_sent_at)->not->toBeNull();
});

test('chat routes enforce role boundaries between team and kol portal', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $kolUser = User::factory()->create(['role' => 'kol', 'approval_status' => 'approved']);

    $this->actingAs($kolUser)
        ->get(route('messages.index'))
        ->assertForbidden();

    $this->actingAs($kolUser)
        ->get(route('portal.messages'))
        ->assertOk();

    $this->actingAs($admin)
        ->get(route('portal.messages'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('messages.index'))
        ->assertOk();
});
