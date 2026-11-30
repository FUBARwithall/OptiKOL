<?php

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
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
        <h1 class="text-xl font-black tracking-tight text-slate-900">Buat Akun OptiKOL</h1>
        <p class="text-xs text-slate-500">Daftarkan akun untuk mengakses platform kampanye Torch.</p>
    </div>

    <form wire:submit="register" class="space-y-4">
        <!-- Name -->
        <div>
            <label for="name" class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap</label>
            <input
                wire:model="name"
                id="name"
                type="text"
                name="name"
                required
                autofocus
                autocomplete="name"
                placeholder="Nama lengkap Anda"
                class="input input-bordered input-sm w-full text-xs h-10"
            />
            <x-input-error :messages="$errors->get('name')" class="mt-1.5" />
        </div>

        <!-- Email Address -->
        <div>
            <label for="email" class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
            <input
                wire:model="email"
                id="email"
                type="email"
                name="email"
                required
                autocomplete="username"
                placeholder="nama@gmail.com"
                class="input input-bordered input-sm w-full text-xs h-10"
            />
            <x-input-error :messages="$errors->get('email')" class="mt-1.5" />
        </div>

        <!-- Password -->
        <div>
            <label for="password" class="block text-xs font-semibold text-slate-700 mb-1">Kata Sandi</label>
            <input
                wire:model="password"
                id="password"
                type="password"
                name="password"
                required
                autocomplete="new-password"
                placeholder="Minimal 8 karakter"
                class="input input-bordered input-sm w-full text-xs h-10"
            />
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <!-- Confirm Password -->
        <div>
            <label for="password_confirmation" class="block text-xs font-semibold text-slate-700 mb-1">Konfirmasi Kata Sandi</label>
            <input
                wire:model="password_confirmation"
                id="password_confirmation"
                type="password"
                name="password_confirmation"
                required
                autocomplete="new-password"
                placeholder="Ulangi kata sandi"
                class="input input-bordered input-sm w-full text-xs h-10"
            />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-1.5" />
        </div>

        <button type="submit" class="btn btn-primary w-full text-xs font-semibold h-10">
            Daftar
        </button>

        <p class="text-center text-xs text-slate-500 pt-1">
            Sudah punya akun?
            <a href="{{ route('login') }}" wire:navigate class="font-semibold text-primary hover:underline">
                Masuk di sini
            </a>
        </p>
    </form>
</div>
