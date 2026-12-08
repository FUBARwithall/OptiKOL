<?php

use App\Models\User;
use App\Models\Kol;
use App\Models\KolSocial;
use App\Models\KolSocialContent;
use App\Services\Scraper\ProfileScraperService;
use Livewire\Livewire;

test('authenticated user can view kol database page', function () {
    $user = User::factory()->create(['role' => 'kol_specialist']);

    $this->actingAs($user)
        ->get(route('kols.index'))
        ->assertOk()
        ->assertSee('Kurasi KOL');
});

test('cpm calculator route redirects to kol database page', function () {
    $user = User::factory()->create(['role' => 'kol_specialist']);

    $this->actingAs($user)
        ->get(route('kols.calculator'))
        ->assertRedirect('/kols');
});

test('specialist can register kol without triggering a scraper', function () {
    $user = User::factory()->create(['role' => 'kol_specialist']);

    Livewire::actingAs($user)
        ->test(\App\Livewire\Kols\Index::class)
        ->set('name', 'Sarah Backpacker')
        ->set('platform', 'tiktok')
        ->set('username', 'sarahbackpack')
        ->set('phone', '081298765432')
        ->set('rate_card', 1500000)
        ->set('manual_followers', 25000)
        ->set('manual_avg_views', 12000)
        ->call('saveKol');

    $kol = Kol::where('name', 'Sarah Backpacker')->first();
    expect($kol)->not->toBeNull();
    expect($kol->phone)->toBe('081298765432');
    expect($kol->follower_count)->toBe(25000);
    expect($kol->tier)->not->toBeNull();
    expect($kol->socials()->count())->toBe(1);
    expect($kol->socials->first()->username)->toBe('sarahbackpack');
    expect((float) $kol->socials->first()->avg_views)->toBe(12000.0);
    expect($kol->socials->first()->contents()->count())->toBe(0);
    expect($kol->socials->first()->last_scraped_at)->toBeNull();
    expect($kol->cpm_calculated)->toBeGreaterThan(0);
    expect($kol->cpm_status)->not->toBeNull();
});

test('manual metrics are stored once on the primary account for multi-platform kols', function () {
    $user = User::factory()->create(['role' => 'kol_specialist']);

    Livewire::actingAs($user)
        ->test(\App\Livewire\Kols\Index::class)
        ->set('name', 'Multi Platform Creator')
        ->set('accounts', [
            ['platform' => 'tiktok', 'username' => 'multi', 'rate_card' => null],
            ['platform' => 'instagram', 'username' => 'multi', 'rate_card' => null],
            ['platform' => 'youtube', 'username' => 'multi', 'rate_card' => null],
        ])
        ->set('rate_card', 3000000)
        ->set('manual_followers', 50000)
        ->set('manual_avg_views', 25000)
        ->call('saveKol')
        ->assertHasNoErrors();

    $kol = Kol::where('name', 'Multi Platform Creator')->firstOrFail();
    $socials = $kol->socials()->orderBy('platform')->get();

    expect($socials)->toHaveCount(3);
    expect((int) $kol->follower_count)->toBe(50000);
    expect((float) $kol->aggregate_avg_views)->toBe(25000.0);
    expect($kol->tier)->toBe('micro_b');

    // CPM must be based on 25k views, not 75k (3 x the manual value).
    expect((float) $kol->cpm_calculated)->toBe(120000.0);
    expect($kol->cpm_status)->toBe('gagal');

    // Only the primary account owns the manual metrics.
    expect($socials->where('avg_views', '>', 0))->toHaveCount(1);
    expect($socials->where('follower_count', '>', 0))->toHaveCount(1);
});

test('kol can be created without manual metrics without violating not-null columns', function () {
    $user = User::factory()->create(['role' => 'kol_specialist']);

    Livewire::actingAs($user)
        ->test(\App\Livewire\Kols\Index::class)
        ->set('name', 'Unmeasured Creator')
        ->set('accounts', [
            ['platform' => 'tiktok', 'username' => 'unmeasured', 'rate_card' => null],
        ])
        ->call('saveKol')
        ->assertHasNoErrors();

    $kol = Kol::where('name', 'Unmeasured Creator')->firstOrFail();

    expect((int) $kol->follower_count)->toBe(0);
    expect($kol->tier)->toBeNull();
    expect((float) $kol->aggregate_avg_views)->toBe(0.0);
    expect($kol->cpm_calculated)->toBeNull();
    expect($kol->cpm_status)->toBeNull();
    expect($kol->socials()->first()->avg_views)->toEqual(0);
});

test('removing a platform requires confirmation and deletes its scraped history', function () {
    $user = User::factory()->create(['role' => 'admin']);
    $kol = Kol::create(['name' => 'Two Platforms', 'rate_card' => 1000000]);

    $tiktok = KolSocial::create([
        'kol_id' => $kol->id,
        'platform' => 'tiktok',
        'username' => 'twoplatforms',
        'profile_url' => 'https://www.tiktok.com/@twoplatforms',
        'follower_count' => 10000,
        'avg_views' => 10000,
        'median_views' => 10000,
    ]);

    $instagram = KolSocial::create([
        'kol_id' => $kol->id,
        'platform' => 'instagram',
        'username' => 'twoplatforms',
        'profile_url' => 'https://www.instagram.com/twoplatforms',
        'follower_count' => 10000,
        'avg_views' => 20000,
        'median_views' => 20000,
    ]);

    $content = KolSocialContent::create([
        'kol_social_id' => $instagram->id,
        'sample_rank' => 1,
        'views' => 5000,
    ]);

    app(ProfileScraperService::class)->recalculateAggregates($kol);
    expect((float) $kol->fresh()->aggregate_avg_views)->toBe(30000.0);

    $component = Livewire::actingAs($user)
        ->test(\App\Livewire\Kols\Index::class)
        ->call('openEditModal', $kol->id)
        ->set('accounts', [
            ['platform' => 'tiktok', 'username' => 'twoplatforms', 'rate_card' => null],
        ])
        ->call('saveKol')
        ->assertSet('showRemovePlatformsModal', true)
        ->assertSet('pendingRemovedPlatforms', ['Instagram']);

    // Nothing is deleted until the user confirms.
    expect($kol->socials()->count())->toBe(2);

    $component->call('confirmRemovePlatforms')
        ->assertSet('showCreateModal', false)
        ->assertSet('showRemovePlatformsModal', false);

    $kol->refresh();

    expect($kol->socials()->count())->toBe(1);
    expect($kol->socials()->first()->id)->toBe($tiktok->id);
    expect(KolSocial::find($instagram->id))->toBeNull();
    expect(KolSocialContent::find($content->id))->toBeNull();

    // Aggregates are recalculated from the remaining platform only.
    expect((float) $kol->aggregate_avg_views)->toBe(10000.0);
    expect((int) $kol->follower_count)->toBe(10000);
    expect((float) $kol->cpm_calculated)->toBe(100000.0);
});

test('editing manual metrics updates the primary account and aggregates', function () {
    $user = User::factory()->create(['role' => 'admin']);
    $kol = Kol::create(['name' => 'Manual Editor', 'rate_card' => 1000000]);

    $social = KolSocial::create([
        'kol_id' => $kol->id,
        'platform' => 'tiktok',
        'username' => 'manualeditor',
        'profile_url' => 'https://www.tiktok.com/@manualeditor',
        'follower_count' => 10000,
        'avg_views' => 10000,
        'median_views' => 10000,
    ]);

    app(ProfileScraperService::class)->recalculateAggregates($kol);

    Livewire::actingAs($user)
        ->test(\App\Livewire\Kols\Index::class)
        ->call('openEditModal', $kol->id)
        ->assertSet('manual_followers', 10000)
        ->assertSet('manual_avg_views', 10000.0)
        ->set('manual_followers', 200000)
        ->set('manual_avg_views', 50000)
        ->call('saveKol')
        ->assertHasNoErrors();

    $kol->refresh();
    $social->refresh();

    expect((int) $social->follower_count)->toBe(200000);
    expect((float) $social->avg_views)->toBe(50000.0);
    expect((float) $social->cpm_calculated)->toBe(20000.0);

    expect((int) $kol->follower_count)->toBe(200000);
    expect($kol->tier)->toBe('middle_b');
    expect((float) $kol->aggregate_avg_views)->toBe(50000.0);
    expect((float) $kol->cpm_calculated)->toBe(20000.0);
    expect($kol->cpm_status)->toBe('ok');
});

test('aggregate recalculation clears stale cpm values when inputs disappear', function () {
    $kol = Kol::create(['name' => 'Stale Metrics', 'rate_card' => 1000000]);

    KolSocial::create([
        'kol_id' => $kol->id,
        'platform' => 'tiktok',
        'username' => 'stalemetrics',
        'profile_url' => 'https://www.tiktok.com/@stalemetrics',
        'follower_count' => 0,
        'avg_views' => 0,
    ]);

    $kol->forceFill([
        'follower_count' => 999,
        'tier' => 'nano',
        'cpv_calculated' => 0.5,
        'cpm_calculated' => 99999,
        'cpm_status' => 'gagal',
    ])->saveQuietly();

    app(ProfileScraperService::class)->recalculateAggregates($kol);
    $kol->refresh();

    expect((float) $kol->follower_count)->toBe(0.0);
    expect($kol->tier)->toBeNull();
    expect((float) $kol->aggregate_avg_views)->toBe(0.0);
    expect((float) $kol->cpv_calculated)->toBe(0.0);
    expect($kol->cpm_calculated)->toBeNull();
    expect($kol->cpm_status)->toBeNull();
});

test('removing the primary platform does not copy its metrics to the next account', function () {
    $user = User::factory()->create(['role' => 'admin']);
    $kol = Kol::create(['name' => 'Primary Switch', 'rate_card' => 1000000]);

    KolSocial::create([
        'kol_id' => $kol->id,
        'platform' => 'tiktok',
        'username' => 'primaryswitch',
        'profile_url' => 'https://www.tiktok.com/@primaryswitch',
        'follower_count' => 10000,
        'avg_views' => 10000,
        'median_views' => 10000,
    ]);

    $instagram = KolSocial::create([
        'kol_id' => $kol->id,
        'platform' => 'instagram',
        'username' => 'primaryswitch',
        'profile_url' => 'https://www.instagram.com/primaryswitch',
        'follower_count' => 20000,
        'avg_views' => 20000,
        'median_views' => 20000,
    ]);

    app(ProfileScraperService::class)->recalculateAggregates($kol);

    Livewire::actingAs($user)
        ->test(\App\Livewire\Kols\Index::class)
        ->call('openEditModal', $kol->id)
        ->call('removePlatform', 0)
        ->assertSet('manual_followers', null)
        ->assertSet('manual_avg_views', null)
        ->call('saveKol')
        ->call('confirmRemovePlatforms');

    $kol->refresh();
    $instagram->refresh();

    expect($kol->socials()->count())->toBe(1);
    expect((int) $instagram->follower_count)->toBe(20000);
    expect((float) $instagram->avg_views)->toBe(20000.0);
    expect((int) $kol->follower_count)->toBe(20000);
    expect((float) $kol->aggregate_avg_views)->toBe(20000.0);
});

test('kol search is case-insensitive for names and platform usernames', function () {
    $user = User::factory()->create(['role' => 'kol_specialist']);

    Kol::create(['name' => 'Alpha Creator']);
    Kol::create(['name' => 'Beta Creator']);
    $gamma = Kol::create(['name' => 'Gamma Creator']);

    KolSocial::create([
        'kol_id' => $gamma->id,
        'platform' => 'tiktok',
        'username' => 'AlphaTraveler',
        'profile_url' => 'https://www.tiktok.com/@alphatraveler',
    ]);

    Livewire::actingAs($user)
        ->test(\App\Livewire\Kols\Index::class)
        ->set('search', 'ALPHA CREATOR')
        ->assertSee('Alpha Creator')
        ->assertDontSee('Beta Creator')
        ->assertDontSee('Gamma Creator');

    Livewire::actingAs($user)
        ->test(\App\Livewire\Kols\Index::class)
        ->set('search', 'alphatraveler')
        ->assertSee('Gamma Creator')
        ->assertDontSee('Alpha Creator');
});

test('filterByCpm toggles cpm filter array without type error', function () {
    $user = User::factory()->create(['role' => 'kol_specialist']);

    Livewire::actingAs($user)
        ->test(\App\Livewire\Kols\Index::class)
        ->call('filterByCpm', 'worth_it')
        ->assertSet('cpmFilter', ['worth_it'])
        ->call('filterByCpm', 'worth_it')
        ->assertSet('cpmFilter', []);
});

test('kol rate card accepts Indonesian thousands format and assign modal shows fit score and remaining budget', function () {
    $user = User::factory()->create(['role' => 'admin']);

    Livewire::actingAs($user)
        ->test(\App\Livewire\Kols\Index::class)
        ->call('openCreateModal')
        ->set('name', 'Kreator Ribuan')
        ->set('rate_card', '500.000')
        ->set('accounts', [
            ['platform' => 'tiktok', 'username' => 'kreatorribuan', 'rate_card' => '1.500.000'],
        ])
        ->call('saveKol')
        ->assertHasNoErrors();

    $kol = Kol::where('name', 'Kreator Ribuan')->with('socials')->first();
    expect($kol)->not->toBeNull();
    expect((float) $kol->rate_card)->toBe(500000.0);
    expect((float) $kol->socials->first()->rate_card)->toBe(1500000.0);

    $campaign = \App\Models\Campaign::create([
        'name' => 'Campaign Fit Test',
        'status' => 'active',
        'budget' => 12000000,
        'created_by' => $user->id,
    ]);

    Livewire::actingAs($user)
        ->test(\App\Livewire\Kols\Index::class)
        ->call('openAssignCampaignModal', $kol->id)
        ->assertSee('Campaign Fit Test')
        ->assertSee('Sisa Rp 12.000.000')
        ->assertSee('Skor ');
});


test('only admin can edit or delete kol records and email syncs to linked portal user', function () {
    $specialist = User::factory()->create(['role' => 'kol_specialist']);
    $admin = User::factory()->create(['role' => 'admin']);
    $portalUser = User::factory()->create(['role' => 'kol', 'email' => 'typo@mgmail.com']);
    $kol = Kol::create([
        'user_id' => $portalUser->id,
        'name' => 'Creator Lama',
        'email' => 'typo@mgmail.com',
        'rate_card' => 2000000,
    ]);
    KolSocial::create([
        'kol_id' => $kol->id,
        'platform' => 'tiktok',
        'username' => 'creatorlama',
        'profile_url' => 'https://www.tiktok.com/@creatorlama',
    ]);

    // KOL Specialist cannot see Edit/Delete actions or invoke edit/delete methods
    Livewire::actingAs($specialist)
        ->test(\App\Livewire\Kols\Index::class)
        ->assertDontSee('Edit Data KOL')
        ->assertDontSeeHtml('wire:click="confirmDelete')
        ->call('openEditModal', $kol->id)
        ->assertForbidden();

    Livewire::actingAs($specialist)
        ->test(\App\Livewire\Kols\Index::class)
        ->call('confirmDelete', $kol->id)
        ->assertForbidden();

    // Admin can edit KOL name & email and linked user email is synced
    Livewire::actingAs($admin)
        ->test(\App\Livewire\Kols\Index::class)
        ->assertSee('Edit Data KOL')
        ->call('openEditModal', $kol->id)
        ->assertSet('email', 'typo@mgmail.com')
        ->set('name', 'Creator Baru')
        ->set('email', 'creator.baru@gmail.com')
        ->call('saveKol')
        ->assertHasNoErrors();

    expect($kol->fresh()->name)->toBe('Creator Baru')
        ->and($kol->fresh()->email)->toBe('creator.baru@gmail.com')
        ->and($portalUser->fresh()->email)->toBe('creator.baru@gmail.com');
});
