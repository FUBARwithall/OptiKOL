<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        $intended = Session::pull('url.intended');
        $target = route('dashboard', absolute: false);

        if ($intended) {
            $path = parse_url($intended, PHP_URL_PATH) ?: '';
            $isKol = auth()->user()?->role === 'kol';
            $isPortalPath = str_starts_with($path, '/portal') || $path === '/dashboard';

            if (($isKol && $isPortalPath) || (! $isKol && ! str_starts_with($path, '/portal'))) {
                $target = $intended;
            }
        }

        $this->redirect($target);
    }
}; ?>

<div class="space-y-5">
    <div class="space-y-1">
        <h1 class="text-xl font-black tracking-tight text-slate-900">Masuk ke OptiKOL</h1>
        <p class="text-xs text-slate-500">Gunakan akun tim Torch atau akun Creator Portal Anda.</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-2" :status="session('status')" />

    <form wire:submit="login" class="space-y-4">
        <!-- Email Address -->
        <div>
            <label for="email" class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
            <input
                wire:model="form.email"
                id="email"
                type="email"
                name="email"
                required
                autofocus
                autocomplete="username"
                placeholder="nama@gmail.com"
                class="input input-bordered input-sm w-full text-xs h-10"
            />
            <x-input-error :messages="$errors->get('form.email')" class="mt-1.5" />
        </div>

        <!-- Password -->
        <div>
            <div class="flex items-center justify-between mb-1">
                <label for="password" class="block text-xs font-semibold text-slate-700">Kata Sandi</label>
                @if (Route::has('password.request'))
                    <a class="text-[11px] font-medium text-slate-500 hover:text-primary transition-colors" href="{{ route('password.request') }}" wire:navigate>
                        Lupa kata sandi?
                    </a>
                @endif
            </div>
            <input
                wire:model="form.password"
                id="password"
                type="password"
                name="password"
                required
                autocomplete="current-password"
                placeholder="Masukkan kata sandi"
                class="input input-bordered input-sm w-full text-xs h-10"
            />
            <x-input-error :messages="$errors->get('form.password')" class="mt-1.5" />
        </div>

        <!-- Remember Me -->
        <div>
            <label for="remember" class="inline-flex items-center gap-2 cursor-pointer select-none">
                <input wire:model="form.remember" id="remember" type="checkbox" class="checkbox checkbox-xs checkbox-primary" name="remember">
                <span class="text-xs text-slate-600">Ingat saya di perangkat ini</span>
            </label>
        </div>

        <button type="submit" class="btn btn-primary w-full text-xs font-semibold h-10">
            Masuk
        </button>

        @if (Route::has('register'))
            <p class="text-center text-xs text-slate-500 pt-1">
                Belum punya akun?
                <a href="{{ route('register') }}" wire:navigate class="font-semibold text-primary hover:underline">
                    Daftar sekarang
                </a>
            </p>
        @endif
    </form>
</div>
