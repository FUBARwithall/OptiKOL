<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public string $name = '';
    public string $email = '';
    public $avatar = null;

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    public function updatedAvatar(): void
    {
        $this->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = Auth::user();
        if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $user->avatar_path = $this->avatar->store('avatars/users', 'public');
        $user->save();
        $this->avatar = null;

        $this->dispatch('profile-updated', name: $user->name);
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);

        if ($this->avatar) {
            if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $user->avatar_path = $this->avatar->store('avatars/users', 'public');
            $this->avatar = null;
        }

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        $this->dispatch('profile-updated', name: $user->name);
    }

    public function removeAvatar(): void
    {
        $user = Auth::user();
        if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $user->update(['avatar_path' => null]);
        $this->avatar = null;
        $this->dispatch('profile-updated', name: $user->name);
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function sendVerification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }
}; ?>

<section
    x-data="{ editingProfile: @js($errors->hasAny(['name', 'email'])) }"
    @profile-updated.window="editingProfile = false"
>
    <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/75 flex items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-bold text-slate-900">
                Informasi Profil
            </h2>
        </div>

        <button
            type="button"
            x-show="!editingProfile"
            @click="editingProfile = true; $nextTick(() => document.getElementById('name')?.focus())"
            class="btn btn-ghost btn-xs gap-1.5 text-slate-600 hover:text-slate-900"
            title="Edit nama &amp; email"
        >
            <x-icon name="o-pencil-square" class="w-4 h-4" />
            <span>Edit</span>
        </button>
    </div>

    <form wire:submit="updateProfileInformation" class="p-5 space-y-5">
        <div class="flex flex-wrap items-center gap-5">
            @php $currentAvatar = auth()->user()?->avatarUrl(); @endphp
            <label
                for="avatar"
                class="group relative block h-24 w-24 shrink-0 cursor-pointer overflow-hidden rounded-full border border-slate-200 bg-slate-100"
                title="Klik untuk mengganti foto profil"
            >
                @if ($avatar && method_exists($avatar, 'isPreviewable') && $avatar->isPreviewable())
                    <img src="{{ $avatar->temporaryUrl() }}" alt="Preview Foto Profil" class="h-full w-full object-cover transition duration-150 group-hover:grayscale" />
                @elseif ($currentAvatar)
                    <img src="{{ $currentAvatar }}" alt="{{ auth()->user()->name }}" class="h-full w-full object-cover transition duration-150 group-hover:grayscale" />
                @else
                    <div class="flex h-full w-full items-center justify-center font-mono text-lg font-bold text-slate-600">
                        {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                    </div>
                @endif

                <div class="absolute inset-0 flex items-center justify-center bg-slate-900/45 opacity-0 transition-opacity duration-150 group-hover:opacity-100">
                    <x-icon name="o-pencil" class="h-5 w-5 text-white" />
                </div>
            </label>
            <input wire:model="avatar" id="avatar" type="file" accept="image/png,image/jpeg,image/webp" class="hidden" />

            <div class="space-y-1.5">
                <div class="text-sm font-bold text-slate-900">{{ auth()->user()->name }}</div>
                <div class="text-sm font-mono text-slate-500">{{ auth()->user()->email }}</div>

                @if ($currentAvatar || $avatar)
                    <div class="pt-0.5">
                        <button type="button" wire:click="removeAvatar" class="btn btn-ghost btn-xs px-0 text-rose-600 hover:bg-transparent hover:underline">
                            Hapus Foto Profil
                        </button>
                    </div>
                @endif
                <x-input-error class="mt-1" :messages="$errors->get('avatar')" />
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="name" class="mb-1 block text-sm font-semibold text-slate-700">Nama</label>
                <input
                    wire:model="name"
                    id="name"
                    name="name"
                    type="text"
                    :disabled="!editingProfile"
                    :class="editingProfile ? 'bg-white text-slate-900' : 'bg-slate-100 text-slate-500 cursor-not-allowed'"
                    class="input input-bordered input-sm w-full text-sm transition-colors"
                    required
                    autocomplete="name"
                />
                <x-input-error class="mt-1.5" :messages="$errors->get('name')" />
            </div>

            <div>
                <label for="email" class="mb-1 block text-sm font-semibold text-slate-700">Email</label>
                <input
                    wire:model="email"
                    id="email"
                    name="email"
                    type="email"
                    :disabled="!editingProfile"
                    :class="editingProfile ? 'bg-white text-slate-900' : 'bg-slate-100 text-slate-500 cursor-not-allowed'"
                    class="input input-bordered input-sm w-full text-sm font-mono transition-colors"
                    required
                    autocomplete="username"
                />
                <x-input-error class="mt-1.5" :messages="$errors->get('email')" />
            </div>
        </div>

        @if (auth()->user() instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! auth()->user()->hasVerifiedEmail())
            <div class="rounded-lg border border-amber-200 bg-amber-50/70 p-3 text-sm text-amber-800">
                <p>
                    {{ __('Your email address is unverified.') }}
                    <button wire:click.prevent="sendVerification" class="underline font-semibold hover:text-amber-950 ml-1">
                        {{ __('Click here to re-send the verification email.') }}
                    </button>
                </p>

                @if (session('status') === 'verification-link-sent')
                    <p class="mt-1.5 font-semibold text-emerald-700">
                        {{ __('A new verification link has been sent to your email address.') }}
                    </p>
                @endif
            </div>
        @endif

        <div class="flex items-center gap-3 pt-1" x-show="editingProfile || @js((bool) $avatar)" x-cloak>
            <button type="submit" class="btn btn-primary btn-sm text-sm font-semibold">
                Simpan Perubahan
            </button>

            <button
                type="button"
                x-show="editingProfile"
                @click="editingProfile = false"
                class="btn btn-ghost btn-sm text-sm text-slate-600"
            >
                Batal
            </button>

            <x-action-message class="text-sm font-semibold text-emerald-600" on="profile-updated">
                Tersimpan.
            </x-action-message>
        </div>
    </form>
</section>
