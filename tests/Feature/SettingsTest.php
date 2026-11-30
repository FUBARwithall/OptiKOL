<?php

use App\Livewire\Settings\Index;
use App\Models\AppSetting;
use App\Models\User;
use App\Services\Scraper\ProfileScraperService;
use Livewire\Livewire;

test('admin can view settings page and specialist is forbidden', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $specialist = User::factory()->create(['role' => 'kol_specialist']);

    $this->actingAs($admin)
        ->get(route('settings.index'))
        ->assertOk()
        ->assertSee('Pengaturan Sistem');

    $this->actingAs($specialist)
        ->get(route('settings.index'))
        ->assertForbidden();
});

test('settings model encrypts value in database and decrypts on retrieval', function () {
    $plain = 'my_secret_apify_token_12345';
    AppSetting::set('apify_api_token', $plain, true);

    // Pastikan nilai mentah di database berstatus ciphertext terenkripsi (tidak sama dengan plain)
    $rawInDb = AppSetting::where('key', 'apify_api_token')->value('value');
    expect($rawInDb)->not->toBe($plain)
        ->and($rawInDb)->toContain('eyJ'); // Laravel standard serialized/encrypted string format

    // Pastikan getter mendekripsi ke bentuk aslinya
    expect(AppSetting::get('apify_api_token'))->toBe($plain);
});

test('profile scraper service reads token directly from database app_settings', function () {
    AppSetting::set('apify_api_token', 'test_db_token_xyz', true);

    $service = new ProfileScraperService();
    // Test aborted run checks token from DB
    $result = $service->startActorRun('tiktok', 'testuser');

    // Karena token dummy, Apify mengembalikan unauthorized bukan 'APIFY_API_TOKEN is not configured'
    expect($result['success'])->toBeFalse()
        ->and($result['message'])->not->toContain('APIFY_API_TOKEN is not configured');
});
