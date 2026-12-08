<div class="max-w-3xl space-y-6">
    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-3 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 text-xs font-mono tracking-wider text-slate-400 uppercase">
                <span>KOL Portal / My Profile</span>
                @if($kol?->tier)
                    <span>&middot;</span>
                    <span class="font-bold text-slate-600">{{ strtoupper(str_replace('_', ' ', $kol->tier)) }}</span>
                @endif
            </div>
            <h1 class="text-2xl font-black tracking-tight text-slate-900 mt-1">
                Profil Akun
            </h1>
            <p class="text-sm sm:text-sm text-slate-500 mt-0.5">
                Kelola foto profil, email login, informasi pengiriman, rate card, dan kata sandi Anda.
            </p>
        </div>

        <div class="flex items-center gap-2 self-start sm:self-auto">
            <a
                href="{{ route('portal.deliverables') }}"
                class="btn btn-ghost border border-slate-300 btn-sm text-sm font-semibold"
            >
                My Deliverables
            </a>
        </div>
    </div>

    {{-- SINGLE COLUMN STACK (Matching Admin /profile) --}}
    <div class="space-y-6">
        {{-- CARD 1: INFORMASI PROFIL (Avatar + Akun + Kontak & Rate Card) --}}
        <div
            x-data="{ editingProfile: false }"
            @profile-updated.window="editingProfile = false"
            class="rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-2xs"
        >
            <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/75 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">
                        Informasi Profil
                    </h2>
                </div>

                @if($kol)
                    <button
                        type="button"
                        x-show="!editingProfile"
                        @click="editingProfile = true; $nextTick(() => document.getElementById('portal-email')?.focus())"
                        class="btn btn-ghost btn-xs gap-1.5 text-slate-600 hover:text-slate-900"
                        title="Edit informasi profil &amp; rate card"
                    >
                        <x-icon name="o-pencil-square" class="w-4 h-4" />
                        <span>Edit</span>
                    </button>
                @endif
            </div>

            <div class="p-5 space-y-5">
                {{-- Avatar Row (Matching Admin Circle Avatar with Hover Pencil) --}}
                <form wire:submit.prevent="updateAvatar" class="flex flex-wrap items-center gap-5">
                    @php $portalAvatarUrl = $kol?->avatarUrl() ?? $user?->avatarUrl(); @endphp
                    <label
                        for="portal-avatar"
                        class="group relative block h-24 w-24 shrink-0 cursor-pointer overflow-hidden rounded-full border border-slate-200 bg-slate-100"
                        title="Klik untuk mengganti foto profil"
                    >
                        @if ($avatar && method_exists($avatar, 'isPreviewable') && $avatar->isPreviewable())
                            <img src="{{ $avatar->temporaryUrl() }}" alt="Preview Foto Profil" class="h-full w-full object-cover transition duration-150 group-hover:grayscale" />
                        @elseif ($portalAvatarUrl)
                            <img src="{{ $portalAvatarUrl }}" alt="{{ $user?->name }}" class="h-full w-full object-cover transition duration-150 group-hover:grayscale" />
                        @else
                            <div class="flex h-full w-full items-center justify-center font-mono text-lg font-bold text-slate-600">
                                {{ strtoupper(substr($kol?->name ?? $user?->name ?? 'KL', 0, 2)) }}
                            </div>
                        @endif

                        <div class="absolute inset-0 flex items-center justify-center bg-slate-900/45 opacity-0 transition-opacity duration-150 group-hover:opacity-100">
                            <x-icon name="o-pencil" class="h-5 w-5 text-white" />
                        </div>
                    </label>
                    <input wire:model="avatar" id="portal-avatar" type="file" accept="image/png,image/jpeg,image/webp" class="hidden" />

                    <div class="space-y-1.5 min-w-0 flex-1">
                        <div class="text-sm font-bold text-slate-900 truncate">{{ $kol?->name ?? $user?->name }}</div>
                        <div class="text-sm font-mono text-slate-500 truncate">{{ $user?->email ?? $kol?->email }}</div>

                        <div class="flex flex-wrap items-center gap-3 pt-0.5">
                            @if ($avatar)
                                <button type="submit" class="btn btn-primary btn-xs font-semibold">
                                    Simpan Foto
                                </button>
                            @endif
                            @if ($portalAvatarUrl || $avatar)
                                <button type="button" wire:click="removeAvatar" class="btn btn-ghost btn-xs px-0 text-rose-600 hover:bg-transparent hover:underline">
                                    Hapus Foto Profil
                                </button>
                            @endif
                        </div>
                        @error('avatar') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                    </div>
                </form>

                @if(! $kol)
                    <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/60 p-6 text-center space-y-1.5">
                        <x-icon name="o-user-circle" class="mx-auto h-8 w-8 text-slate-400" />
                        <h3 class="text-sm font-bold text-slate-800">Profil Kreator Belum Ditautkan</h3>
                        <p class="text-xs text-slate-500 max-w-md mx-auto">
                            Akun Anda (<span class="font-mono text-slate-700">{{ $user?->email }}</span>) belum terhubung dengan data KOL Brand. Anda tetap dapat mengganti kata sandi di bawah ini sambil menunggu penautan oleh Admin.
                        </p>
                    </div>
                @else
                    <form wire:submit.prevent="updateProfile" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="mb-1 block text-sm font-semibold text-slate-700">Nama Kreator / Akun</label>
                                <input
                                    type="text"
                                    value="{{ $kol->name }}"
                                    disabled
                                    class="input input-bordered input-sm w-full text-sm bg-slate-100 text-slate-500 cursor-not-allowed"
                                />
                            </div>

                            <div>
                                <label for="portal-email" class="mb-1 block text-sm font-semibold text-slate-700">Email Login</label>
                                <input
                                    id="portal-email"
                                    type="email"
                                    wire:model="email"
                                    :disabled="!editingProfile"
                                    :class="editingProfile ? 'bg-white text-slate-900' : 'bg-slate-100 text-slate-500 cursor-not-allowed'"
                                    placeholder="nama@gmail.com"
                                    class="input input-bordered input-sm w-full text-sm font-mono transition-colors"
                                    required
                                />
                                @error('email') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="portal-real-name" class="mb-1 block text-sm font-semibold text-slate-700">Nama Lengkap (Penerima / Administrasi)</label>
                                <input
                                    id="portal-real-name"
                                    type="text"
                                    wire:model="real_name"
                                    :disabled="!editingProfile"
                                    :class="editingProfile ? 'bg-white text-slate-900' : 'bg-slate-100 text-slate-500 cursor-not-allowed'"
                                    placeholder="Nama sesuai KTP / rekening"
                                    class="input input-bordered input-sm w-full text-sm transition-colors"
                                />
                                @error('real_name') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="portal-phone" class="mb-1 block text-sm font-semibold text-slate-700">Nomor WhatsApp Aktif</label>
                                <input
                                    id="portal-phone"
                                    type="text"
                                    wire:model="phone"
                                    :disabled="!editingProfile"
                                    :class="editingProfile ? 'bg-white text-slate-900' : 'bg-slate-100 text-slate-500 cursor-not-allowed'"
                                    placeholder="0812xxxxxxxx"
                                    class="input input-bordered input-sm w-full text-sm font-mono transition-colors"
                                />
                                @error('phone') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label for="portal-rate-card" class="mb-1 block text-sm font-semibold text-slate-700">Rate Card Standar (Rp)</label>
                            <input
                                id="portal-rate-card"
                                type="number"
                                wire:model="rate_card"
                                :disabled="!editingProfile"
                                :class="editingProfile ? 'bg-white text-slate-900' : 'bg-slate-100 text-slate-500 cursor-not-allowed'"
                                min="0"
                                step="10000"
                                class="input input-bordered input-sm w-full text-sm font-mono font-semibold transition-colors"
                                required
                            />
                            <p class="mt-1 text-xs text-slate-400">
                                Menjadi acuan kampanye baru. Nilai deal pada kampanye yang sudah berjalan tetap mengikuti kesepakatan awal.
                            </p>
                            @error('rate_card') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="portal-address" class="mb-1 block text-sm font-semibold text-slate-700">Alamat Pengiriman Produk Kampanye</label>
                            <textarea
                                id="portal-address"
                                wire:model="address"
                                rows="2"
                                :disabled="!editingProfile"
                                :class="editingProfile ? 'bg-white text-slate-900' : 'bg-slate-100 text-slate-500 cursor-not-allowed'"
                                placeholder="Jalan, nomor rumah, RT/RW, kecamatan, kota, dan kode pos..."
                                class="textarea textarea-bordered w-full text-sm transition-colors"
                            ></textarea>
                            @error('address') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="flex items-center gap-3 pt-1" x-show="editingProfile" x-cloak>
                            <button
                                type="submit"
                                wire:loading.attr="disabled"
                                class="btn btn-primary btn-sm text-sm font-semibold"
                            >
                                Simpan Perubahan
                            </button>

                            <button
                                type="button"
                                @click="editingProfile = false"
                                class="btn btn-ghost btn-sm text-sm text-slate-600"
                            >
                                Batal
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>

        @if($kol)
            @php
                $cpmLabel = match($kol->cpm_status) {
                    'worth_it' => '✓ Worth It',
                    'bagus' => '✓ Bagus',
                    'ok' => '· OK',
                    'perlu_diperbaiki' => '! Perlu Negosiasi',
                    'gagal' => '✕ Overpriced',
                    default => '— Belum Terhitung',
                };
                $cpmClass = match($kol->cpm_status) {
                    'worth_it', 'bagus' => 'text-emerald-600',
                    'ok' => 'text-blue-600',
                    'perlu_diperbaiki' => 'text-amber-600',
                    'gagal' => 'text-rose-600',
                    default => 'text-slate-400',
                };
            @endphp

            {{-- CARD 2: METRIK & KLASIFIKASI BRAND --}}
            <div class="rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-2xs">
                <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/75 flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Metrik &amp; Klasifikasi Brand</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Dihitung otomatis dari data akun sosial Anda (read-only).</p>
                    </div>
                    <span class="text-sm font-semibold {{ $cpmClass }}">{{ $cpmLabel }}</span>
                </div>

                <div class="p-4 grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <x-stat-card
                        label="Tier Kreator"
                        :value="$kol->tier ? strtoupper(str_replace('_', ' ', $kol->tier)) : '—'"
                        :sub="number_format((int) $kol->follower_count) . ' followers'"
                    />
                    <x-stat-card
                        label="Estimasi CPM"
                        :value="$kol->cpm_calculated ? 'Rp ' . number_format((float) $kol->cpm_calculated, 0, ',', '.') : '—'"
                        :sub="strip_tags($cpmLabel)"
                    />
                    <x-stat-card
                        label="Avg Views"
                        :value="number_format((float) $kol->aggregate_avg_views, 0, ',', '.')"
                        sub="Rata-rata tayangan"
                    />
                    <x-stat-card
                        label="Engagement"
                        :value="number_format((float) $kol->aggregate_engagement_rate, 2) . '%'"
                        sub="Rata-rata interaksi"
                    />
                </div>
            </div>

            {{-- CARD 3: AKUN SOSIAL & RATE CARD PER PLATFORM --}}
            <div class="rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-2xs">
                <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/75">
                    <h2 class="text-sm font-bold text-slate-900">Akun Sosial &amp; Rate Card per Platform</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Atur tarif khusus per platform. Kosongkan jika mengikuti rate card standar.</p>
                </div>

                @if($kol->socials->isEmpty())
                    <div class="p-6 text-center text-sm text-slate-400">
                        Belum ada akun media sosial yang tertaut. Hubungi PIC untuk sinkronisasi akun.
                    </div>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach($kol->socials as $social)
                            <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-xs font-bold uppercase tracking-wider text-slate-500">{{ $social->platform }}</span>
                                        <span class="text-sm font-bold text-slate-900 truncate">{{ $social->username ?: '-' }}</span>
                                        @if($social->safe_profile_url)
                                            <a
                                                href="{{ $social->safe_profile_url }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="text-xs font-semibold text-primary hover:underline shrink-0"
                                            >
                                                Profil &nearr;
                                            </a>
                                        @endif
                                    </div>
                                    <div class="mt-1 flex flex-wrap items-center gap-2 text-xs font-mono text-slate-500 tabular-nums">
                                        <span>{{ number_format((int) $social->follower_count) }} foll</span>
                                        <span>&middot;</span>
                                        <span>{{ number_format((float) $social->avg_views, 0, ',', '.') }} avg views</span>
                                        <span>&middot;</span>
                                        <span>{{ number_format((float) $social->engagement_rate, 2) }}% ER</span>
                                        @if($social->cpm_calculated)
                                            <span>&middot;</span>
                                            <span class="text-slate-700 font-semibold">CPM Rp {{ number_format((float) $social->cpm_calculated, 0, ',', '.') }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 sm:w-64 shrink-0">
                                    <div class="relative flex-1">
                                        <span class="pointer-events-none absolute inset-y-0 left-2.5 flex items-center font-mono text-xs text-slate-400">Rp</span>
                                        <input
                                            type="number"
                                            min="0"
                                            step="10000"
                                            wire:model="platformRateCards.{{ $social->id }}"
                                            placeholder="Ikut standar ({{ number_format((float) $kol->rate_card, 0, ',', '.') }})"
                                            class="input input-bordered input-xs w-full pl-8 font-mono text-sm text-slate-900"
                                        />
                                    </div>
                                    <button
                                        type="button"
                                        wire:click="savePlatformRateCard('{{ $social->id }}')"
                                        wire:loading.attr="disabled"
                                        class="btn btn-outline border-slate-300 btn-xs text-sm font-semibold text-slate-800 shrink-0"
                                    >
                                        Simpan
                                    </button>
                                </div>
                            </div>
                            @error("platformRateCards.{$social->id}") <p class="px-5 pb-3 text-xs text-error">{{ $message }}</p> @enderror
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        {{-- CARD 4: PERBARUI KATA SANDI (Matching Admin Collapsible Password Card) --}}
        <div
            x-data="{ showPasswordForm: false }"
            @password-updated.window="showPasswordForm = false"
            class="rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-2xs"
        >
            <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/75 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Perbarui Kata Sandi</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Gunakan kata sandi yang panjang dan acak agar akun tetap aman.
                    </p>
                </div>

                <button
                    type="button"
                    x-show="!showPasswordForm"
                    @click="showPasswordForm = true; $nextTick(() => document.getElementById('portal_current_password')?.focus())"
                    class="btn btn-outline btn-xs text-sm font-semibold shrink-0"
                >
                    Ubah Kata Sandi
                </button>
            </div>

            <form wire:submit.prevent="updatePassword" x-show="showPasswordForm" x-cloak class="p-5 space-y-4">
                <div>
                    <label for="portal_current_password" class="mb-1 block text-sm font-semibold text-slate-700">Kata Sandi Saat Ini</label>
                    <input
                        id="portal_current_password"
                        type="password"
                        wire:model="current_password"
                        autocomplete="current-password"
                        class="input input-bordered input-sm w-full text-sm text-slate-900"
                        required
                    />
                    @error('current_password') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="portal_new_password" class="mb-1 block text-sm font-semibold text-slate-700">Kata Sandi Baru</label>
                        <input
                            id="portal_new_password"
                            type="password"
                            wire:model="password"
                            autocomplete="new-password"
                            class="input input-bordered input-sm w-full text-sm text-slate-900"
                            required
                        />
                        @error('password') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="portal_password_confirmation" class="mb-1 block text-sm font-semibold text-slate-700">Konfirmasi Kata Sandi</label>
                        <input
                            id="portal_password_confirmation"
                            type="password"
                            wire:model="password_confirmation"
                            autocomplete="new-password"
                            class="input input-bordered input-sm w-full text-sm text-slate-900"
                            required
                        />
                        @error('password_confirmation') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-1">
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        class="btn btn-primary btn-sm text-sm font-semibold"
                    >
                        Perbarui Password
                    </button>
                    <button
                        type="button"
                        @click="showPasswordForm = false"
                        class="btn btn-ghost btn-sm text-sm text-slate-600"
                    >
                        Batal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
