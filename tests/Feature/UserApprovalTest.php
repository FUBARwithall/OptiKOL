<?php

use App\Livewire\Kols\Approvals;
use App\Models\Kol;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Livewire\Volt\Volt;

test('pending and rejected users cannot log in', function () {
    $pending = User::factory()->pending()->create([
        'email' => 'pending@gmail.com',
        'password' => Hash::make('password123'),
    ]);

    $rejected = User::factory()->create([
        'email' => 'rejected@gmail.com',
        'password' => Hash::make('password123'),
        'approval_status' => 'rejected',
        'rejection_reason' => 'Tidak dikenal',
    ]);

    Volt::test('pages.auth.login')
        ->set('form.email', $pending->email)
        ->set('form.password', 'password123')
        ->call('login')
        ->assertHasErrors('form.email');

    $this->assertGuest();

    Volt::test('pages.auth.login')
        ->set('form.email', $rejected->email)
        ->set('form.password', 'password123')
        ->call('login')
        ->assertHasErrors('form.email');

    $this->assertGuest();
});

test('only admin can access kols approvals page and middleware blocks unapproved sessions', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $specialist = User::factory()->create(['role' => 'kol_specialist']);
    $kolUser = User::factory()->create(['role' => 'kol']);
    $pendingSpecialist = User::factory()->pending()->create(['role' => 'kol_specialist']);

    $this->actingAs($specialist)->get(route('kols.approvals'))->assertForbidden();
    $this->actingAs($kolUser)->get(route('kols.approvals'))->assertForbidden();
    $this->actingAs($pendingSpecialist)->get(route('kols.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('kols.approvals'))->assertOk();
});

test('admin can approve pending user as kol linked to profile and user can then log in', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $pending = User::factory()->pending()->create([
        'name' => 'Calon Kreator',
        'email' => 'calon@gmail.com',
        'password' => Hash::make('password123'),
    ]);
    $kol = Kol::create(['name' => 'Calon Kreator', 'email' => 'calon@gmail.com']);

    $this->actingAs($admin);

    Livewire::test(Approvals::class)
        ->assertSee('Calon Kreator')
        ->call('openApproveModal', $pending->id)
        ->set('approveRole', 'kol')
        ->set('approveKolId', $kol->id)
        ->call('confirmApprove')
        ->assertHasNoErrors();

    $pending->refresh();
    $kol->refresh();

    expect($pending->approval_status)->toBe('approved')
        ->and($pending->role)->toBe('kol')
        ->and($pending->approved_by)->toBe($admin->id)
        ->and($kol->user_id)->toBe($pending->id);

    auth()->logout();

    Volt::test('pages.auth.login')
        ->set('form.email', $pending->email)
        ->set('form.password', 'password123')
        ->call('login')
        ->assertHasNoErrors();

    $this->assertAuthenticatedAs($pending);
});

test('admin can reject pending user with reason and cannot reject self', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $pending = User::factory()->pending()->create(['name' => 'Pendaftar Asing']);

    $this->actingAs($admin);

    Livewire::test(Approvals::class)
        ->call('openRejectModal', $admin->id)
        ->assertSet('showRejectModal', false)
        ->call('openRejectModal', $pending->id)
        ->set('rejectionReason', 'Bukan tim Torch')
        ->call('confirmReject')
        ->assertHasNoErrors();

    $pending->refresh();
    expect($pending->approval_status)->toBe('rejected')
        ->and($pending->rejection_reason)->toBe('Bukan tim Torch');
});

test('approve and reject modal submit buttons stay inside their form elements', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin);

    $html = Livewire::test(Approvals::class)->html();

    expect($html)->toMatch('/wire:submit\.prevent="confirmApprove"[\s\S]*?Setujui Akun[\s\S]*?<\/form>/')
        ->and($html)->toMatch('/wire:submit\.prevent="confirmReject"[\s\S]*?Tolak Akun[\s\S]*?<\/form>/');
});
