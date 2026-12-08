<?php

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Handle an incoming registration request.
     */
    public function register(): void
    {
        $throttleKey = 'register|'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan pendaftaran. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        RateLimiter::hit($throttleKey, 60);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $validated['approval_status'] = 'pending';

        event(new Registered($user = User::create($validated)));

        session()->flash('status', 'Pendaftaran berhasil! Akun Anda menunggu persetujuan Admin sebelum dapat masuk.');

        $this->redirect(route('login', absolute: false), navigate: true);
    }
}; ?>

<div class="space-y-5">
    <div class="space-y-1">
        <h1 class="text-lg font-black tracking-tight text-slate-900">Buat Akun OptiKOL</h1>
        <p class="text-sm text-slate-500">Daftarkan akun untuk mengakses platform kampanye.</p>
    </div>

    <form wire:submit="register" class="space-y-4">
        <!-- Name -->
        <div>
            <label for="name" class="block text-sm font-semibold text-slate-700 mb-1">Nama Lengkap</label>
            <input
                wire:model="name"
                id="name"
                type="text"
                name="name"
                required
                autofocus
                autocomplete="name"
                placeholder="Nama lengkap Anda"
                class="input input-bordered input-sm w-full text-sm h-10"
            />
            <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
        </div>

        <!-- Email Address -->
        <div>
            <label for="email" class="block text-sm font-semibold text-slate-700 mb-1">Email</label>
            <input
                wire:model="email"
                id="email"
                type="email"
                name="email"
                required
                autocomplete="username"
                placeholder="nama@gmail.com"
                class="input input-bordered input-sm w-full text-sm h-10"
            />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <!-- Password -->
        <div x-data="{ show: false }">
            <label for="password" class="block text-sm font-semibold text-slate-700 mb-1">Kata Sandi</label>
            <div class="relative">
                <input
                    wire:model="password"
                    id="password"
                    x-bind:type="show ? 'text' : 'password'"
                    name="password"
                    required
                    autocomplete="new-password"
                    placeholder="Minimal 8 karakter"
                    class="input input-bordered input-sm w-full pr-10 text-sm h-10"
                />
                <button
                    type="button"
                    x-on:click="show = !show"
                    class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-700"
                    title="Tampilkan / Sembunyikan kata sandi"
                >
                    <x-icon x-show="!show" name="o-eye" class="h-4 w-4" />
                    <x-icon x-show="show" x-cloak name="o-eye-slash" class="h-4 w-4" />
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <!-- Confirm Password -->
        <div x-data="{ showConfirm: false }">
            <label for="password_confirmation" class="block text-sm font-semibold text-slate-700 mb-1">Konfirmasi Kata Sandi</label>
            <div class="relative">
                <input
                    wire:model="password_confirmation"
                    id="password_confirmation"
                    x-bind:type="showConfirm ? 'text' : 'password'"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                    placeholder="Ulangi kata sandi"
                    class="input input-bordered input-sm w-full pr-10 text-sm h-10"
                />
                <button
                    type="button"
                    x-on:click="showConfirm = !showConfirm"
                    class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-700"
                    title="Tampilkan / Sembunyikan konfirmasi kata sandi"
                >
                    <x-icon x-show="!showConfirm" name="o-eye" class="h-4 w-4" />
                    <x-icon x-show="showConfirm" x-cloak name="o-eye-slash" class="h-4 w-4" />
                </button>
            </div>
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5" />
        </div>

        <button type="submit" class="btn btn-primary w-full text-sm font-semibold h-10">
            Daftar
        </button>

        <p class="text-center text-sm text-slate-500 pt-1">
            Sudah punya akun?
            <a href="{{ route('login') }}" wire:navigate class="font-semibold text-primary hover:underline">
                Masuk di sini
            </a>
        </p>
    </form>
</div>
