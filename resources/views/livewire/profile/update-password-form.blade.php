<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Volt\Component;

new class extends Component
{
    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Update the password for the currently authenticated user.
     */
    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => ['required', 'string', 'current_password'],
                'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $e;
        }

        Auth::user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        $this->dispatch('password-updated');
    }
}; ?>

<section
    x-data="{ showPasswordForm: @js($errors->hasAny(['current_password', 'password', 'password_confirmation'])) }"
    @password-updated.window="showPasswordForm = false"
>
    <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/75 flex items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-bold text-slate-900">
                Keamanan Kata Sandi
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">
                Gunakan kata sandi yang panjang dan acak agar akun tetap aman.
            </p>
        </div>

        <div class="flex items-center gap-3">
            <x-action-message class="text-sm font-semibold text-emerald-600" on="password-updated">
                Kata sandi diperbarui.
            </x-action-message>

            <button
                type="button"
                x-show="!showPasswordForm"
                @click="showPasswordForm = true; $nextTick(() => document.getElementById('update_password_current_password')?.focus())"
                class="btn btn-outline btn-xs text-sm font-semibold"
            >
                Ubah Kata Sandi
            </button>
        </div>
    </div>

    <form wire:submit="updatePassword" x-show="showPasswordForm" x-cloak class="p-5 space-y-4">
        <div>
            <label for="update_password_current_password" class="mb-1 block text-sm font-semibold text-slate-700">Kata Sandi Saat Ini</label>
            <input wire:model="current_password" id="update_password_current_password" name="current_password" type="password" class="input input-bordered input-sm w-full text-sm text-slate-900" autocomplete="current-password" />
            <x-input-error :messages="$errors->get('current_password')" class="mt-1.5" />
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="update_password_password" class="mb-1 block text-sm font-semibold text-slate-700">Kata Sandi Baru</label>
                <input wire:model="password" id="update_password_password" name="password" type="password" class="input input-bordered input-sm w-full text-sm text-slate-900" autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
            </div>

            <div>
                <label for="update_password_password_confirmation" class="mb-1 block text-sm font-semibold text-slate-700">Konfirmasi Kata Sandi</label>
                <input wire:model="password_confirmation" id="update_password_password_confirmation" name="password_confirmation" type="password" class="input input-bordered input-sm w-full text-sm text-slate-900" autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5" />
            </div>
        </div>

        <div class="flex items-center gap-2 pt-1">
            <button type="submit" class="btn btn-primary btn-sm text-sm font-semibold">
                Perbarui Password
            </button>
            <button type="button" @click="showPasswordForm = false" class="btn btn-ghost btn-sm text-sm text-slate-600">
                Batal
            </button>
        </div>
    </form>
</section>
