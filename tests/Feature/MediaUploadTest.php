<?php

use App\Livewire\Kols\Approvals;
use App\Livewire\Kols\Index as KolsIndex;
use App\Livewire\Products\Index as ProductsIndex;
use App\Models\Kol;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Livewire\Volt\Volt;

test('user can upload replace and remove profile avatar', function () {
    Storage::fake('public');

    $user = User::factory()->create(['role' => 'kol_specialist', 'approval_status' => 'approved']);
    $this->actingAs($user);

    $firstFile = UploadedFile::fake()->image('avatar1.jpg', 200, 200);

    Volt::test('profile.update-profile-information-form')
        ->set('avatar', $firstFile)
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $user->refresh();
    expect($user->avatar_path)->not->toBeNull();
    Storage::disk('public')->assertExists($user->avatar_path);
    expect($user->avatarUrl())->not->toBeNull();

    $firstPath = $user->avatar_path;
    $secondFile = UploadedFile::fake()->image('avatar2.png', 200, 200);

    Volt::test('profile.update-profile-information-form')
        ->set('avatar', $secondFile)
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $user->refresh();
    Storage::disk('public')->assertMissing($firstPath);
    Storage::disk('public')->assertExists($user->avatar_path);

    Volt::test('profile.update-profile-information-form')
        ->call('removeAvatar')
        ->assertHasNoErrors();

    $user->refresh();
    expect($user->avatar_path)->toBeNull();
    expect($user->avatarUrl())->toBeNull();
});

test('product image can be uploaded replaced and cleaned up on delete', function () {
    Storage::fake('public');

    $admin = User::factory()->create(['role' => 'admin', 'approval_status' => 'approved']);
    $this->actingAs($admin);

    $image1 = UploadedFile::fake()->image('bag1.jpg', 400, 400);

    Livewire::test(ProductsIndex::class)
        ->call('openCreateModal')
        ->set('name', 'Commuter Backpack 20L')
        ->set('sku', 'PRD-TEST-01')
        ->set('image', $image1)
        ->call('save')
        ->assertHasNoErrors();

    $product = Product::where('sku', 'PRD-TEST-01')->firstOrFail();
    expect($product->image_path)->not->toBeNull();
    Storage::disk('public')->assertExists($product->image_path);

    $oldPath = $product->image_path;
    $image2 = UploadedFile::fake()->image('bag2.webp', 400, 400);

    Livewire::test(ProductsIndex::class)
        ->call('openEditModal', $product->id)
        ->set('image', $image2)
        ->call('save')
        ->assertHasNoErrors();

    $product->refresh();
    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($product->image_path);

    $currentPath = $product->image_path;

    Livewire::test(ProductsIndex::class)
        ->call('confirmDelete', $product->id)
        ->call('delete');

    Storage::disk('public')->assertMissing($currentPath);
    expect(Product::find($product->id))->toBeNull();
});

test('kol avatar upload and single source transfer on user approval', function () {
    Storage::fake('public');

    $admin = User::factory()->create(['role' => 'admin', 'approval_status' => 'approved']);
    $this->actingAs($admin);

    $kolAvatar = UploadedFile::fake()->image('kol.png', 300, 300);

    Livewire::test(KolsIndex::class)
        ->call('openCreateModal')
        ->set('name', 'Kreator Uji')
        ->set('accounts', [['platform' => 'tiktok', 'username' => 'kreatoruji', 'rate_card' => 1000000]])
        ->set('avatar', $kolAvatar)
        ->call('saveKol')
        ->assertHasNoErrors();

    $kol = Kol::where('name', 'Kreator Uji')->firstOrFail();
    expect($kol->avatar_path)->not->toBeNull();
    Storage::disk('public')->assertExists($kol->avatar_path);
    $storedPath = $kol->avatar_path;

    $pendingUser = User::factory()->create([
        'role' => 'kol',
        'approval_status' => 'pending',
        'email' => 'kreatoruji@example.com',
    ]);

    Livewire::test(Approvals::class)
        ->call('openApproveModal', $pendingUser->id)
        ->set('approveRole', 'kol')
        ->set('approveKolId', $kol->id)
        ->call('confirmApprove')
        ->assertHasNoErrors();

    $pendingUser->refresh();
    $kol->refresh();

    expect($kol->user_id)->toBe($pendingUser->id);
    expect($pendingUser->avatar_path)->toBe($storedPath);
    expect($kol->avatar_path)->toBeNull();
    expect($kol->avatarUrl())->toBe($pendingUser->avatarUrl());
});

test('non image upload is rejected by validation', function () {
    Storage::fake('public');

    $admin = User::factory()->create(['role' => 'admin', 'approval_status' => 'approved']);
    $this->actingAs($admin);

    $pdf = UploadedFile::fake()->create('not-an-image.pdf', 120, 'application/pdf');

    Livewire::test(ProductsIndex::class)
        ->call('openCreateModal')
        ->set('name', 'Invalid Image Product')
        ->set('image', $pdf)
        ->call('save')
        ->assertHasErrors(['image']);
});
