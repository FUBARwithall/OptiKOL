<?php

namespace App\Livewire\Portal;

use App\Models\Kol;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;
use Mary\Traits\Toast;

class Profile extends Component
{
    use Toast, WithFileUploads;

    public $avatar = null;

    // KOL Profile fields
    public string $email = '';
    public string $real_name = '';
    public string $phone = '';
    public string $address = '';
    public string $rate_card = '0';

    /** @var array<string, string> */
    public array $platformRateCards = [];

    // Password fields
    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    public function mount(): void
    {
        $user = Auth::user();
        $kol = $this->resolveKol()?->load('socials');

        $this->email = (string) ($user?->email ?? $kol?->email ?? '');

        if ($kol) {
            $this->real_name = (string) ($kol->real_name ?? '');
            $this->phone = (string) ($kol->phone ?? '');
            $this->address = (string) ($kol->address ?? '');
            $this->rate_card = $kol->rate_card !== null
                ? (string) ((int) round((float) $kol->rate_card))
                : '0';

            foreach ($kol->socials as $social) {
                $this->platformRateCards[$social->id] = $social->rate_card !== null
                    ? (string) ((int) round((float) $social->rate_card))
                    : '';
            }
        }
    }

    public function updateAvatar(): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $this->validate([
            'avatar' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'avatar.required' => 'Pilih file foto terlebih dahulu.',
            'avatar.image' => 'File harus berupa gambar.',
            'avatar.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $kol = $this->resolveKol();

        if ($user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
            Storage::disk('public')->delete($user->avatar_path);
        }
        if ($kol && $kol->avatar_path && Storage::disk('public')->exists($kol->avatar_path)) {
            Storage::disk('public')->delete($kol->avatar_path);
        }

        $user->update(['avatar_path' => $this->avatar->store('avatars/users', 'public')]);
        if ($kol && $kol->avatar_path) {
            $kol->update(['avatar_path' => null]);
        }

        $this->avatar = null;
        $this->success('Foto profil berhasil diperbarui.');
    }

    public function removeAvatar(): void
    {
        $user = Auth::user();
        $kol = $this->resolveKol();

        if ($user && $user->avatar_path && Storage::disk('public')->exists($user->avatar_path)) {
            Storage::disk('public')->delete($user->avatar_path);
        }
        if ($kol && $kol->avatar_path && Storage::disk('public')->exists($kol->avatar_path)) {
            Storage::disk('public')->delete($kol->avatar_path);
        }

        $user?->update(['avatar_path' => null]);
        if ($kol && $kol->avatar_path) {
            $kol->update(['avatar_path' => null]);
        }

        $this->avatar = null;
        $this->success('Foto profil berhasil dihapus.');
    }

    public function updateProfile(): void
    {
        $user = Auth::user();
        $kol = $this->resolveKol();
        if (! $user || ! $kol) {
            $this->error('Profil KOL Anda belum ditautkan.');
            return;
        }

        $this->email = mb_strtolower(trim($this->email));

        $validated = $this->validate([
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'real_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:1000',
            'rate_card' => 'required|numeric|min:0|max:999999999',
        ], [
            'email.required' => 'Email login wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email tersebut sudah digunakan oleh akun lain.',
            'rate_card.required' => 'Rate card wajib diisi (isi 0 jika belum ditentukan).',
            'rate_card.numeric' => 'Rate card harus berupa angka.',
            'rate_card.min' => 'Rate card tidak boleh negatif.',
        ]);

        DB::transaction(function () use ($user, $kol, $validated) {
            $user->email = $validated['email'];
            $user->save();

            $kol->email = $validated['email'];
            $kol->real_name = trim((string) ($validated['real_name'] ?? '')) ?: null;
            $kol->phone = trim((string) ($validated['phone'] ?? '')) ?: null;
            $kol->address = trim((string) ($validated['address'] ?? '')) ?: null;
            $kol->rate_card = (float) $validated['rate_card'];
            $kol->save();
        });

        // Keep fallback CPM on socials without custom rate_card in sync
        foreach ($kol->socials()->whereNull('rate_card')->get() as $social) {
            $this->syncSocialCpm($social, (float) $kol->rate_card);
        }

        $this->rate_card = (string) ((int) round((float) $kol->rate_card));
        $this->dispatch('profile-updated');
        $this->success('Profil & rate card berhasil diperbarui.');
    }

    public function savePlatformRateCard(string $socialId): void
    {
        $kol = $this->resolveKol();
        if (! $kol) {
            $this->error('Profil KOL Anda belum ditautkan.');
            return;
        }

        $social = $kol->socials()->whereKey($socialId)->firstOrFail();

        $this->validate([
            "platformRateCards.{$socialId}" => 'nullable|numeric|min:0|max:999999999',
        ], [
            "platformRateCards.{$socialId}.numeric" => 'Rate card platform harus berupa angka.',
            "platformRateCards.{$socialId}.min" => 'Rate card platform tidak boleh negatif.',
        ]);

        $raw = trim((string) ($this->platformRateCards[$socialId] ?? ''));
        $newRate = $raw !== '' ? (float) $raw : null;

        $effectiveRate = ($newRate !== null && $newRate > 0)
            ? $newRate
            : (float) $kol->rate_card;

        $avgCpm = $effectiveRate > 0 && $social->avg_views > 0
            ? round(($effectiveRate / $social->avg_views) * 1000, 2)
            : null;
        $medianCpm = $effectiveRate > 0 && $social->median_views > 0
            ? round(($effectiveRate / $social->median_views) * 1000, 2)
            : null;
        $cpmStatus = $avgCpm !== null ? Kol::determineCpmStatus($avgCpm) : null;

        $social->update([
            'rate_card' => $newRate,
            'cpm_calculated' => $avgCpm,
            'median_cpm_calculated' => $medianCpm,
            'cpm_status' => $cpmStatus,
        ]);

        $this->platformRateCards[$socialId] = $newRate !== null
            ? (string) ((int) round($newRate))
            : '';

        $this->success('Rate card ' . ucfirst($social->platform) . ' berhasil diperbarui.');
    }

    protected function syncSocialCpm(\App\Models\KolSocial $social, float $fallbackRate): void
    {
        $effectiveRate = ($social->rate_card !== null && (float) $social->rate_card > 0)
            ? (float) $social->rate_card
            : $fallbackRate;

        $avgCpm = $effectiveRate > 0 && $social->avg_views > 0
            ? round(($effectiveRate / $social->avg_views) * 1000, 2)
            : null;
        $medianCpm = $effectiveRate > 0 && $social->median_views > 0
            ? round(($effectiveRate / $social->median_views) * 1000, 2)
            : null;

        $social->update([
            'cpm_calculated' => $avgCpm,
            'median_cpm_calculated' => $medianCpm,
            'cpm_status' => $avgCpm !== null ? Kol::determineCpmStatus($avgCpm) : null,
        ]);
    }

    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => ['required', 'string', 'current_password'],
                'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            ], [
                'current_password.required' => 'Password saat ini wajib diisi.',
                'current_password.current_password' => 'Password saat ini tidak sesuai.',
                'password.required' => 'Password baru wajib diisi.',
                'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            ]);
        } catch (ValidationException $e) {
            $this->reset(['current_password', 'password', 'password_confirmation']);
            throw $e;
        }

        Auth::user()?->update([
            'password' => Hash::make($validated['password']),
        ]);

        $this->reset(['current_password', 'password', 'password_confirmation']);
        $this->dispatch('password-updated');
        $this->success('Password akun berhasil diperbarui.');
    }

    protected function resolveKol(): ?Kol
    {
        return Auth::user()?->resolveKolProfile();
    }

    public function render()
    {
        $kol = $this->resolveKol()?->load('socials');

        return view('livewire.portal.profile', [
            'kol' => $kol,
            'user' => Auth::user(),
        ])->layout('layouts.app');
    }
}
