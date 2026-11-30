<div class="space-y-6">
    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 text-[11px] font-mono tracking-wider text-slate-400 uppercase">
                <span>KOL Portal / My Profile</span>
                @if($kol?->tier)
                    <span>&middot;</span>
                    <span class="font-bold text-slate-600">{{ strtoupper(str_replace('_', ' ', $kol->tier)) }}</span>
                @endif
            </div>
            <h1 class="text-2xl font-black tracking-tight text-slate-900 mt-1">
                My Profile
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Perbarui rate card standar, alamat pengiriman produk Torch, nomor WhatsApp, dan keamanan akun Anda.
            </p>
        </div>

        <div class="flex items-center gap-2 self-start sm:self-auto">
            <a
                href="{{ route('portal.deliverables') }}"
                class="btn btn-ghost border border-slate-300 btn-sm text-xs font-semibold"
            >
                My Deliverables
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- LEFT COLUMN: EDITABLE FORMS --}}
        <div class="lg:col-span-7 space-y-6">
            @if(! $kol)
                <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/60 p-8 text-center space-y-2">
                    <x-icon name="o-user-circle" class="mx-auto h-9 w-9 text-slate-400" />
                    <h3 class="text-sm font-bold text-slate-800">Profil Kreator Belum Ditautkan</h3>
                    <p class="text-xs text-slate-500 max-w-md mx-auto">
                        Akun Anda (<span class="font-mono text-slate-700">{{ $user?->email }}</span>) belum terhubung dengan data KOL Torch. Anda tetap dapat mengganti password akun di bawah ini sambil menunggu penautan oleh tim PIC Torch.
                    </p>
                </div>
            @else
                {{-- CREATOR DETAILS & RATE CARD --}}
                <div class="rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-2xs">
                    <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/75">
                        <h2 class="text-xs font-bold text-slate-900">Informasi Kontak, Pengiriman & Rate Card</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">Data ini digunakan tim Torch untuk pengiriman produk kampanye dan referensi kerja sama.</p>
                    </div>

                    <form wire:submit.prevent="updateProfile" class="p-5 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Kreator / Akun</label>
                                <input
                                    type="text"
                                    value="{{ $kol->name }}"
                                    disabled
                                    class="input input-bordered input-sm w-full text-xs bg-slate-50 text-slate-500 cursor-not-allowed"
                                />
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-700">Email Terdaftar</label>
                                <input
                                    type="email"
                                    value="{{ $user?->email ?? $kol->email }}"
                                    disabled
                                    class="input input-bordered input-sm w-full text-xs font-mono bg-slate-50 text-slate-500 cursor-not-allowed"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Lengkap (Penerima / Administrasi)</label>
                                <input
                                    type="text"
                                    wire:model="real_name"
                                    placeholder="Nama sesuai KTP / rekening"
                                    class="input input-bordered input-sm w-full text-xs text-slate-900"
                                />
                                @error('real_name') <p class="mt-1 text-[11px] text-error">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-700">Nomor WhatsApp Aktif</label>
                                <input
                                    type="text"
                                    wire:model="phone"
                                    placeholder="0812xxxxxxxx"
                                    class="input input-bordered input-sm w-full text-xs font-mono text-slate-900"
                                />
                                @error('phone') <p class="mt-1 text-[11px] text-error">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Alamat Pengiriman Produk Torch</label>
                            <textarea
                                wire:model="address"
                                rows="3"
                                placeholder="Jalan, nomor rumah, RT/RW, kecamatan, kota, dan kode pos..."
                                class="textarea textarea-bordered w-full text-xs text-slate-900"
                            ></textarea>
                            @error('address') <p class="mt-1 text-[11px] text-error">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Rate Card Standar (Rp) <span class="text-primary">*</span></label>
                            <input
                                type="number"
                                wire:model="rate_card"
                                min="0"
                                step="10000"
                                class="input input-bordered input-sm w-full text-xs font-mono font-semibold text-slate-900"
                                required
                            />
                            <p class="mt-1 text-[11px] text-slate-400">
                                Perubahan rate card memperbarui estimasi CPM profil Anda dan menjadi acuan kampanye baru. Nilai deal (agreed rate) pada kampanye yang sudah berjalan tetap mengikuti kesepakatan awal.
                            </p>
                            @error('rate_card') <p class="mt-1 text-[11px] text-error">{{ $message }}</p> @enderror
                        </div>

                        <div class="flex justify-end border-t border-slate-100 pt-3">
                            <button
                                type="submit"
                                wire:loading.attr="disabled"
                                class="btn btn-primary btn-sm text-xs font-semibold active:scale-[0.98] transition-transform duration-100 ease-out"
                            >
                                Simpan Perubahan Profil
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            {{-- PASSWORD UPDATE --}}
            <div class="rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-2xs">
                <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/75">
                    <h2 class="text-xs font-bold text-slate-900">Keamanan Akun & Ubah Password</h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">Gunakan kombinasi password yang kuat untuk menjaga keamanan akun kreator Anda.</p>
                </div>

                <form wire:submit.prevent="updatePassword" class="p-5 space-y-4">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Password Saat Ini <span class="text-primary">*</span></label>
                        <input
                            type="password"
                            wire:model="current_password"
                            autocomplete="current-password"
                            class="input input-bordered input-sm w-full text-xs text-slate-900"
                            required
                        />
                        @error('current_password') <p class="mt-1 text-[11px] text-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Password Baru <span class="text-primary">*</span></label>
                            <input
                                type="password"
                                wire:model="password"
                                autocomplete="new-password"
                                class="input input-bordered input-sm w-full text-xs text-slate-900"
                                required
                            />
                            @error('password') <p class="mt-1 text-[11px] text-error">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-700">Konfirmasi Password Baru <span class="text-primary">*</span></label>
                            <input
                                type="password"
                                wire:model="password_confirmation"
                                autocomplete="new-password"
                                class="input input-bordered input-sm w-full text-xs text-slate-900"
                                required
                            />
                            @error('password_confirmation') <p class="mt-1 text-[11px] text-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-slate-100 pt-3">
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="btn btn-outline border-slate-300 btn-sm text-xs font-semibold text-slate-800 active:scale-[0.98] transition-transform duration-100 ease-out"
                        >
                            Update Password
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- RIGHT COLUMN: READ-ONLY METRICS & CONNECTED SOCIALS --}}
        <div class="lg:col-span-5 space-y-6">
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

                {{-- PERFORMANCE SNAPSHOT (READ-ONLY) --}}
                <div class="rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-2xs">
                    <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/75 flex items-center justify-between">
                        <div>
                            <h2 class="text-xs font-bold text-slate-900">Metrik & Klasifikasi Torch</h2>
                            <p class="text-[11px] text-slate-500 mt-0.5">Dihitung otomatis dari data akun sosial Anda (read-only).</p>
                        </div>
                    </div>

                    <div class="p-4 grid grid-cols-2 gap-3">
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
                            label="Avg Views Agregat"
                            :value="number_format((float) $kol->aggregate_avg_views, 0, ',', '.')"
                            sub="Rata-rata tayangan"
                        />
                        <x-stat-card
                            label="Engagement Rate"
                            :value="number_format((float) $kol->aggregate_engagement_rate, 2) . '%'"
                            sub="Rata-rata interaksi"
                        />
                    </div>

                    <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/40 flex items-center justify-between text-xs">
                        <span class="text-slate-500">Status Efisiensi CPM</span>
                        <span class="font-semibold {{ $cpmClass }}">{{ $cpmLabel }}</span>
                    </div>
                </div>

                {{-- CONNECTED SOCIAL ACCOUNTS & PER-PLATFORM RATE CARD --}}
                <div class="rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-2xs">
                    <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/75">
                        <h2 class="text-xs font-bold text-slate-900">Akun Sosial & Rate Card per Platform</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">Atur tarif khusus per platform. Kosongkan jika mengikuti rate card standar.</p>
                    </div>

                    @if($kol->socials->isEmpty())
                        <div class="p-6 text-center text-xs text-slate-400">
                            Belum ada akun media sosial yang tertaut. Hubungi PIC Torch untuk sinkronisasi akun.
                        </div>
                    @else
                        <div class="divide-y divide-slate-100">
                            @foreach($kol->socials as $social)
                                <div class="p-4 space-y-2.5">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <span class="font-mono text-[10px] font-bold uppercase tracking-wider text-slate-500">{{ $social->platform }}</span>
                                                <span class="text-xs font-bold text-slate-900 truncate">{{ $social->username ?: '-' }}</span>
                                            </div>
                                            <div class="mt-1 flex flex-wrap items-center gap-2 text-[11px] font-mono text-slate-500">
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

                                        @if($social->profile_url)
                                            <a
                                                href="{{ $social->profile_url }}"
                                                target="_blank"
                                                rel="noopener"
                                                class="text-[11px] font-semibold text-primary hover:underline shrink-0"
                                            >
                                                Profil &nearr;
                                            </a>
                                        @endif
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <div class="relative flex-1">
                                            <span class="pointer-events-none absolute inset-y-0 left-2.5 flex items-center font-mono text-[11px] text-slate-400">Rp</span>
                                            <input
                                                type="number"
                                                min="0"
                                                step="10000"
                                                wire:model="platformRateCards.{{ $social->id }}"
                                                placeholder="Ikut rate standar ({{ number_format((float) $kol->rate_card, 0, ',', '.') }})"
                                                class="input input-bordered input-xs w-full pl-8 font-mono text-xs text-slate-900"
                                            />
                                        </div>
                                        <button
                                            type="button"
                                            wire:click="savePlatformRateCard('{{ $social->id }}')"
                                            wire:loading.attr="disabled"
                                            class="btn btn-outline border-slate-300 btn-xs text-xs font-semibold text-slate-800 shrink-0"
                                        >
                                            Simpan
                                        </button>
                                    </div>
                                    @error("platformRateCards.{$social->id}") <p class="text-[11px] text-error">{{ $message }}</p> @enderror
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>
