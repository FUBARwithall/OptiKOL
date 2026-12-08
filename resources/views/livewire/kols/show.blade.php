<div x-data="{ isEditing: false }" @admin-info-saved.window="isEditing = false" @if(!empty($activeJob)) wire:poll.5s="syncJobState" @endif class="space-y-6">
    @php
        $aggregateAvgViews = (float) $kol->aggregate_avg_views;
        $aggregateEngagement = (float) $kol->aggregate_engagement_rate;
    @endphp

    <div class="flex flex-col gap-4 border-b border-slate-200/80 pb-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="min-w-0">
            <a href="{{ route('kols.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-400 hover:text-primary transition-colors">
                <x-icon name="o-arrow-left" class="h-3.5 w-3.5" />
                Database KOL
            </a>
            <div class="mt-2.5 flex items-center gap-3.5">
                @php $kolAvatarUrl = $kol->avatarUrl(); @endphp
                @if($kolAvatarUrl)
                    <img src="{{ $kolAvatarUrl }}" alt="{{ $kol->name }}" class="h-12 w-12 shrink-0 rounded-full object-cover border border-slate-200/80" />
                @else
                    <div class="h-12 w-12 shrink-0 rounded-full bg-slate-100 text-slate-600 border border-slate-200/80 flex items-center justify-center font-mono text-sm font-bold">
                        {{ strtoupper(substr($kol->name, 0, 2)) }}
                    </div>
                @endif

                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1">
                        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 truncate">{{ $kol->name }}</h1>
                        @if($kol->real_name)
                            <span class="text-sm font-mono text-slate-400">({{ $kol->real_name }})</span>
                        @endif
                    </div>
                    @php
                        $personaText = $kol->personas->isNotEmpty() ? $kol->personas->pluck('name')->join(', ') : $kol->persona;
                    @endphp
                    <div class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-sm text-slate-500">
                        @if($personaText)
                            <span class="font-medium text-slate-600">{{ $personaText }}</span>
                        @else
                            <span>Profil &amp; performa kreator lintas platform</span>
                        @endif
                        @if($kol->products->isNotEmpty())
                            <span class="text-slate-300">&middot;</span>
                            <span>Sampel: <span class="font-medium text-slate-700">{{ $kol->products->pluck('name')->join(', ') }}</span></span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 lg:flex-nowrap shrink-0">
            @php
                $isGlobalRunning = !empty($activeJob);
            @endphp
            <button
                type="button"
                wire:click="syncScrape"
                @if($isGlobalRunning) disabled @endif
                title="Sinkronkan ulang semua platform via Apify"
                class="btn btn-ghost btn-sm h-8 min-h-0 px-2.5 gap-1.5 text-sm font-semibold text-slate-600 hover:bg-slate-100 hover:text-slate-900 whitespace-nowrap {{ $isGlobalRunning ? 'opacity-50 cursor-not-allowed' : '' }}"
            >
                <x-icon name="o-arrow-path" class="h-3.5 w-3.5 {{ $isGlobalRunning ? 'animate-spin' : '' }}" />
                <span>{{ $isGlobalRunning ? 'Scraping...' : 'Sinkronkan' }}</span>
            </button>

            <button
                type="button"
                @click="isEditing = !isEditing"
                class="btn btn-ghost btn-sm h-8 min-h-0 px-3 gap-1.5 rounded-lg border border-slate-200 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 hover:border-slate-300 hover:text-slate-900 whitespace-nowrap"
            >
                <x-icon name="o-pencil-square" class="h-3.5 w-3.5" />
                <span x-text="isEditing ? 'Tutup Kurasi' : 'Kurasi'">Kurasi</span>
            </button>

            <a
                href="{{ route('messages.index', ['kolId' => $kol->id]) }}"
                class="btn btn-outline btn-sm h-8 min-h-0 px-3 gap-1.5 rounded-lg border-slate-200 bg-white text-sm font-semibold text-slate-700 hover:border-primary/40 hover:bg-primary/5 hover:text-primary whitespace-nowrap active:scale-[0.98] transition-all"
            >
                <x-icon name="o-chat-bubble-left-ellipsis" class="h-3.5 w-3.5" />
                Chat KOL
            </a>

            <button
                type="button"
                wire:click="openAssignCampaignModal"
                class="btn btn-primary btn-sm h-8 min-h-0 px-3.5 gap-1.5 rounded-lg text-sm font-semibold whitespace-nowrap active:scale-[0.98] transition-transform duration-150 ease-out"
            >
                <x-icon name="o-megaphone" class="h-3.5 w-3.5" />
                Tugaskan ke Campaign
            </button>
        </div>
    </div>

    {{-- MODAL / DRAWER PANEL UNTUK KURASI INTERNAL --}}
    <div
        x-show="isEditing"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 -translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-2"
        class="rounded-2xl border border-primary/20 bg-primary/5 p-5"
    >
        <div class="flex items-center justify-between border-b border-primary/10 pb-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Kurasi Database & Administrasi</h3>
                <p class="text-sm text-slate-500">Sesuai kolom referensi template kurasi (Persona, Produk Rekomendasi, Shipping Checklist).</p>
            </div>
            <button type="button" @click="isEditing = false" class="btn btn-ghost btn-xs btn-square text-slate-400">
                <x-icon name="o-x-mark" class="h-4 w-4" />
            </button>
        </div>

        <form wire:submit.prevent="saveAdminInfo" class="mt-4 space-y-4">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-sm font-semibold text-slate-700">Nama Asli Sesuai KTP / Rekening</label>
                        <input type="text" wire:model="real_name" placeholder="mis. Adi Hidayat" class="input input-bordered input-sm w-full text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-semibold text-slate-700">Default Rate Card Base (Rp)</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-slate-400">Rp</span>
                            <input
                                type="text"
                                x-on:input="let v = $event.target.value.replace(/\D/g, ''); $event.target.value = v ? new Intl.NumberFormat('id-ID').format(v) : '';"
                                wire:model="base_rate_card"
                                placeholder="15.000.000"
                                class="input input-bordered input-sm w-full pl-9 font-mono text-sm font-bold text-slate-900"
                            />
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    {{-- Persona Multi-Select Dropdown with Search & Checkboxes --}}
                    <div>
                        <x-searchable-multi-select
                            label="KOL Persona"
                            placeholder="Pilih persona relevan..."
                            search-placeholder="Cari nama persona atau kategori..."
                            :items="$availablePersonas"
                            :selected="$selectedPersonaIds"
                            model="selectedPersonaIds"
                        />
                        <p class="mt-1 text-xs text-slate-400">KOL dapat memiliki beberapa persona (mis. Motovlog & Daily Commuter).</p>
                    </div>

                    {{-- Produk Rekomendasi Multi-Select Dropdown with Search & Checkboxes --}}
                    <div>
                        <x-searchable-multi-select
                            label="Rekomendasi Produk Kampanye"
                            placeholder="Pilih produk sampel Brand..."
                            search-placeholder="Cari produk atau kategori..."
                            :items="$availableProducts"
                            :selected="$selectedProductIds"
                            model="selectedProductIds"
                            :show-price="true"
                        />
                        <p class="mt-1 text-xs text-slate-400">Pilih produk yang dikirimkan sebagai sampel kolaborasi.</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-4 border-t border-primary/10 pt-3">
                    <label class="flex cursor-pointer items-center gap-2 text-sm font-semibold text-slate-700">
                        <input type="checkbox" wire:model="product_shipping_checklist" class="checkbox checkbox-primary checkbox-sm rounded" />
                        <span>Product Shipping Checklist (Produk sample telah dikirim ke KOL)</span>
                    </label>

                    <button type="submit" class="btn btn-primary btn-sm gap-1 text-sm font-semibold">
                        <x-icon name="o-check" class="h-3.5 w-3.5" />
                        Simpan Kurasi
                    </button>
                </div>
            </form>
        </div>

    {{-- UNIFIED KPI & SOCIAL SUMMARY CARD --}}
    <section class="rounded-2xl border border-slate-200/80 bg-white shadow-xs overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-3.5 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-2">
                @forelse($kol->socials as $social)
                    <a href="{{ $social->safe_profile_url ?? '#' }}" target="_blank" rel="noopener noreferrer" title="{{ ucfirst($social->platform) }} {{ '@' . $social->username }}" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200/80 bg-slate-50/70 px-2.5 py-1 font-mono text-xs font-semibold text-slate-700 hover:border-primary/40 hover:bg-primary/5 hover:text-primary transition-colors">
                        <x-platform-icon platform="{{ $social->platform }}" class="h-3.5 w-3.5 {{ $social->platform === 'instagram' ? 'text-[#E4405F]' : ($social->platform === 'youtube' ? 'text-[#FF0000]' : 'text-slate-950') }}" />
                        {{ '@' . $social->username }}
                    </a>
                @empty
                    <span class="text-sm text-slate-400">Belum ada akun sosial terhubung</span>
                @endforelse
                @if($kol->phone)
                    <span class="text-slate-200">|</span>
                    <span class="font-mono text-xs tabular-nums text-slate-500">{{ $kol->phone }}</span>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                    <span class="text-xs font-normal text-slate-400">Tier</span>
                    <span class="font-mono uppercase">{{ str_replace('_', ' ', $kol->tier ?? 'Nano') }}</span>
                </span>
                @php
                    $eligColor = match ($kol->cpm_status) {
                        'worth_it', 'bagus' => 'bg-emerald-50 text-emerald-700 border-emerald-200/80',
                        'ok', 'perlu_diperbaiki' => 'bg-amber-50 text-amber-700 border-amber-200/80',
                        'gagal' => 'bg-rose-50 text-rose-700 border-rose-200/80',
                        default => 'bg-slate-50 text-slate-600 border-slate-200/80',
                    };
                @endphp
                <span class="inline-flex items-center gap-1.5 rounded-lg border px-2.5 py-1 text-xs font-semibold {{ $eligColor }}">
                    <span class="text-xs font-normal opacity-75">Eligibility</span>
                    <span>{{ ucfirst(str_replace('_', ' ', $kol->cpm_status ?? 'Pending')) }}</span>
                </span>
            </div>
        </div>

        <div class="grid grid-cols-2 divide-x divide-y divide-slate-100 text-center sm:grid-cols-3 sm:divide-y-0 xl:grid-cols-6">
            <div class="flex flex-col items-center justify-center px-4 py-3.5">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Followers</span>
                <p class="mt-1 font-mono text-base font-extrabold tabular-nums text-slate-900">{{ number_format($kol->follower_count ?? 0) }}</p>
            </div>
            <div class="flex flex-col items-center justify-center px-4 py-3.5">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Avg Views</span>
                <p class="mt-1 font-mono text-base font-extrabold tabular-nums text-slate-900">{{ $aggregateAvgViews > 0 ? number_format($aggregateAvgViews) : '—' }}</p>
            </div>
            <div class="flex flex-col items-center justify-center px-4 py-3.5">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Rate Card</span>
                <p class="mt-1 font-mono text-base font-extrabold tabular-nums text-slate-900">Rp{{ number_format($kol->rate_card ?? 0, 0, ',', '.') }}</p>
            </div>
            <div class="flex flex-col items-center justify-center px-4 py-3.5">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">CPV</span>
                <p class="mt-1 font-mono text-base font-extrabold tabular-nums text-slate-900">Rp{{ number_format($kol->cpv_calculated ?? 0, 2, ',', '.') }}</p>
            </div>
            <div class="flex flex-col items-center justify-center px-4 py-3.5">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">CPM</span>
                <p class="mt-1 font-mono text-base font-extrabold tabular-nums text-slate-900">Rp{{ number_format($kol->cpm_calculated ?? 0, 0, ',', '.') }}</p>
            </div>
            <div class="flex flex-col items-center justify-center px-4 py-3.5">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">Engagement</span>
                <p class="mt-1 font-mono text-base font-extrabold tabular-nums text-slate-900">{{ $aggregateEngagement > 0 ? number_format($aggregateEngagement, 2) . '%' : '—' }}</p>
            </div>
        </div>
    </section>

    <section>
        <div class="mb-3">
            <h2 class="text-lg font-extrabold tracking-tight text-slate-900">Platform details</h2>
            <p class="mt-1 text-sm text-slate-500">Klik kartu untuk membalik (flip) dan melihat performa 10 konten terakhir.</p>
        </div>

        @php
            $connectedPlatforms = $kol->socials->pluck('platform')->toArray();
            $allSupportedPlatforms = [
                'tiktok' => ['name' => 'TikTok', 'color' => 'text-slate-950', 'bg' => 'bg-slate-50'],
                'instagram' => ['name' => 'Instagram', 'color' => 'text-[#E4405F]', 'bg' => 'bg-rose-50/50'],
                'youtube' => ['name' => 'YouTube', 'color' => 'text-[#FF0000]', 'bg' => 'bg-red-50/50'],
            ];
            $remainingPlatforms = array_diff_key($allSupportedPlatforms, array_flip($connectedPlatforms));
        @endphp

        <div class="grid gap-4 lg:grid-cols-3">
            @foreach($kol->socials as $social)
                @php
                    $viewRate = $social->follower_count > 0 && $social->avg_views > 0
                        ? ($social->avg_views / $social->follower_count) * 100
                        : null;
                    $consistency = $social->avg_views > 0 && $social->median_views > 0
                        ? ($social->median_views / $social->avg_views) * 100
                        : null;
                    $isThisScraping = !empty($activeJob) && in_array($social->id, $activeJob['social_ids'] ?? [], true);
                    $isStale = $social->isStale();
                @endphp

                    {{-- FLIP CARD CONTAINER --}}
                    <div x-data="{ isFlipped: false }" class="perspective-1000">
                        <div
                            class="relative h-[585px] w-full transform-style-3d transition-transform duration-500 ease-out"
                            :class="{ 'rotate-y-180': isFlipped }"
                        >
                            {{-- FRONT SIDE (MAIN METRICS) --}}
                            <article
                                @click="if (!$event.target.closest('button') && !$event.target.closest('a') && !$event.target.closest('input')) isFlipped = true"
                                class="backface-hidden flex h-full flex-col justify-between rounded-2xl border p-4 sm:p-5 shadow-sm transition-all hover:shadow-md cursor-pointer select-none {{ $isStale ? 'border-amber-300/90 bg-amber-50/60 hover:border-amber-400' : 'border-slate-200 bg-white hover:border-slate-300' }}"
                            >
                                <div class="flex items-start justify-between gap-3 border-b pb-2.5 {{ $isStale ? 'border-amber-200/70' : 'border-slate-100' }}">
                                    <div class="flex min-w-0 items-center gap-2.5">
                                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-50">
                                            <x-platform-icon platform="{{ $social->platform }}" class="h-4.5 w-4.5 {{ $social->platform === 'instagram' ? 'text-[#E4405F]' : ($social->platform === 'youtube' ? 'text-[#FF0000]' : 'text-slate-950') }}" />
                                        </span>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ $social->platform }}</p>
                                                <span class="text-xs font-mono text-slate-400 uppercase font-semibold">· {{ str_replace('_', ' ', $social->tier ?? 'Nano') }}</span>
                                            </div>
                                            <a href="{{ $social->safe_profile_url ?? '#' }}" target="_blank" rel="noopener noreferrer" class="block truncate font-mono text-sm font-bold text-primary hover:underline">{{ '@' . $social->username }} ↗</a>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-1">
                                        <button
                                            type="button"
                                            wire:click="syncPlatform('{{ $social->id }}')"
                                            wire:loading.attr="disabled"
                                            @if(!empty($activeJob)) disabled @endif
                                            title="{{ $isThisScraping ? 'Sedang di-scrape...' : 'Scrape ' . ucfirst($social->platform) }}"
                                            aria-label="{{ $isThisScraping ? 'Sedang di-scrape...' : 'Scrape ' . ucfirst($social->platform) }}"
                                            class="btn btn-outline btn-xs btn-square shrink-0 transition-all {{ $isThisScraping ? 'opacity-50 cursor-not-allowed bg-slate-100 text-slate-400 border-slate-200' : (!empty($activeJob) ? 'opacity-40 cursor-not-allowed' : '') }}"
                                        >
                                            <span wire:loading.remove wire:target="syncPlatform('{{ $social->id }}')">
                                                <x-icon name="o-arrow-path" class="h-3 w-3 {{ $isThisScraping ? 'animate-spin text-slate-400' : '' }}" />
                                            </span>
                                            <span wire:loading wire:target="syncPlatform('{{ $social->id }}')">
                                                <x-icon name="o-arrow-path" class="h-3 w-3 animate-spin text-slate-400" />
                                            </span>
                                        </button>
                                    </div>
                                </div>

                                <dl class="my-1 flex-1 flex flex-col justify-between divide-y {{ $isStale ? 'divide-amber-200/50' : 'divide-slate-100' }}">
                                    {{-- Platform Specific Rate Card Setting --}}
                                    <div class="flex-1 flex items-center justify-between py-1">
                                        <dt class="text-sm font-semibold text-slate-700">Rate Card {{ ucfirst($social->platform) }}</dt>
                                        <dd class="flex items-center gap-1.5" @click.stop>
                                            <div class="relative w-32">
                                                <span class="pointer-events-none absolute inset-y-0 left-2 flex items-center text-xs text-slate-400">Rp</span>
                                                <input
                                                    type="text"
                                                    x-on:input="let v = $event.target.value.replace(/\D/g, ''); $event.target.value = v ? new Intl.NumberFormat('id-ID').format(v) : '';"
                                                    wire:model.defer="editingRateCards.{{ $social->id }}"
                                                    wire:keydown.enter="savePlatformRateCard('{{ $social->id }}')"
                                                    placeholder="{{ $kol->rate_card > 0 ? number_format((float)$kol->rate_card, 0, ',', '.') : 'Custom' }}"
                                                    class="input input-bordered input-xs h-7 w-full pl-6 pr-1 font-mono text-sm font-bold text-slate-900 bg-white"
                                                />
                                            </div>
                                            <button
                                                type="button"
                                                wire:click="savePlatformRateCard('{{ $social->id }}')"
                                                title="Simpan rate card"
                                                class="btn btn-outline btn-xs h-7 w-7 min-h-0 p-0 rounded-lg border-slate-200 bg-white text-slate-600 hover:border-primary hover:bg-primary hover:text-white shrink-0 transition-colors"
                                            >
                                                <x-icon name="o-check" class="h-3.5 w-3.5" />
                                            </button>
                                        </dd>
                                    </div>

                                    {{-- Followers --}}
                                    <div class="flex-1 flex items-center justify-between py-1">
                                        <dt class="text-sm font-semibold text-slate-500">Followers</dt>
                                        <dd class="font-mono text-sm font-extrabold text-slate-900">{{ number_format($social->follower_count ?? 0) }}</dd>
                                    </div>

                                    {{-- Engagement Rate --}}
                                    <div class="flex-1 flex items-center justify-between py-1" title="Likes + Comments + Shares">
                                        <dt class="text-sm font-semibold text-slate-500">Engagement</dt>
                                        <dd class="font-mono text-sm font-extrabold text-slate-900">{{ $social->engagement_rate > 0 ? number_format($social->engagement_rate, 2) . '%' : '—' }}</dd>
                                    </div>

                                    {{-- Average Views --}}
                                    <div class="flex-1 flex items-center justify-between py-1">
                                        <dt class="text-sm font-semibold text-slate-500">Average views</dt>
                                        <dd class="font-mono text-sm font-extrabold text-slate-900">{{ $social->avg_views ? number_format($social->avg_views) : '—' }}</dd>
                                    </div>

                                    {{-- Median Views --}}
                                    <div class="flex-1 flex items-center justify-between py-1">
                                        <dt class="text-sm font-semibold text-slate-500">Median views</dt>
                                        <dd class="font-mono text-sm font-extrabold text-slate-900">{{ $social->median_views ? number_format($social->median_views) : '—' }}</dd>
                                    </div>

                                    {{-- Average CPV --}}
                                    <div class="flex-1 flex items-center justify-between py-1" title="Rate card / Avg views">
                                        <dt class="text-sm font-semibold text-slate-500">Average CPV</dt>
                                        <dd class="font-mono text-sm font-extrabold text-slate-900">{{ $social->avg_cpv !== null ? 'Rp' . number_format($social->avg_cpv, 2, ',', '.') : '—' }}</dd>
                                    </div>

                                    {{-- Median CPV --}}
                                    <div class="flex-1 flex items-center justify-between py-1" title="Rate card / Median views">
                                        <dt class="text-sm font-semibold text-slate-500">Median CPV</dt>
                                        <dd class="font-mono text-sm font-extrabold text-slate-900">{{ $social->median_cpv !== null ? 'Rp' . number_format($social->median_cpv, 2, ',', '.') : '—' }}</dd>
                                    </div>

                                    {{-- Average CPM --}}
                                    <div class="flex-1 flex items-center justify-between py-1">
                                        <dt class="text-sm font-semibold text-slate-500">Average CPM</dt>
                                        <dd class="flex items-center gap-1 font-mono text-sm font-extrabold text-slate-900">
                                            <span>{{ $social->cpm_calculated ? 'Rp' . number_format($social->cpm_calculated, 0, ',', '.') : '—' }}</span>
                                            @if($social->cpm_status)
                                                @php
                                                    $statusLabel = [
                                                        'worth_it' => '✓ Layak',
                                                        'bagus' => '✓ Bagus',
                                                        'ok' => '· Cukup',
                                                        'perlu_diperbaiki' => '! Evaluasi',
                                                        'gagal' => '✕ Gagal',
                                                    ][$social->cpm_status] ?? str_replace('_', ' ', $social->cpm_status);
                                                    $statusColor = [
                                                        'worth_it' => 'text-emerald-600',
                                                        'bagus' => 'text-slate-700',
                                                        'ok' => 'text-slate-500',
                                                        'perlu_diperbaiki' => 'text-amber-600',
                                                        'gagal' => 'text-rose-600',
                                                    ][$social->cpm_status] ?? 'text-slate-400';
                                                @endphp
                                                <span class="text-xs font-mono font-medium {{ $statusColor }}">
                                                    ({{ $statusLabel }})
                                                </span>
                                            @endif
                                        </dd>
                                    </div>

                                    {{-- Median CPM --}}
                                    <div class="flex-1 flex items-center justify-between py-1">
                                        <dt class="text-sm font-semibold text-slate-500">Median CPM</dt>
                                        <dd class="font-mono text-sm font-extrabold text-slate-900">{{ $social->median_cpm_calculated ? 'Rp' . number_format($social->median_cpm_calculated, 0, ',', '.') : '—' }}</dd>
                                    </div>

                                    {{-- View Rate --}}
                                    <div class="flex-1 flex items-center justify-between py-1" title="Views / Followers">
                                        <dt class="text-sm font-semibold text-slate-500">View rate</dt>
                                        <dd class="font-mono text-sm font-extrabold text-slate-900">{{ $viewRate !== null ? number_format($viewRate, 1) . '%' : '—' }}</dd>
                                    </div>

                                    {{-- Consistency --}}
                                    <div class="flex-1 flex items-center justify-between py-1" title="Median views / Average views">
                                        <dt class="text-sm font-semibold text-slate-500">Consistency</dt>
                                        <dd class="font-mono text-sm font-extrabold text-slate-900">{{ $consistency !== null ? number_format($consistency, 1) . '%' : '—' }}</dd>
                                    </div>
                                </dl>

                                <div class="flex items-center justify-between border-t pt-2 text-xs {{ $isStale ? 'border-amber-200/70 text-amber-700' : 'border-slate-100 text-slate-400' }}">
                                    <span class="{{ $isStale ? 'font-semibold' : '' }}">
                                        @if($isStale)
                                            Stale &middot; Diperbarui {{ $social->last_scraped_at->diffForHumans() }}
                                        @elseif($social->last_scraped_at)
                                            Diperbarui {{ $social->last_scraped_at->diffForHumans() }}
                                        @else
                                            Belum sinkron
                                        @endif
                                    </span>
                                    <span class="inline-flex items-center gap-1 font-semibold text-primary">
                                        10 Video Sample
                                        <x-icon name="o-arrow-path-rounded-square" class="h-3 w-3" />
                                    </span>
                                </div>
                            </article>

                            {{-- BACK SIDE (10 LATEST VIDEOS STATS) --}}
                            <article
                                @click="if (!$event.target.closest('a')) isFlipped = false"
                                class="rotate-y-180 backface-hidden absolute inset-0 flex h-full flex-col justify-between rounded-2xl border p-4 sm:p-5 shadow-sm cursor-pointer select-none {{ $isStale ? 'border-amber-300/90 bg-amber-50/60' : 'border-slate-200 bg-white' }}"
                            >
                                <div class="flex min-h-0 flex-1 flex-col justify-between">
                                    <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                                        <div class="flex items-center gap-2">
                                            <x-platform-icon platform="{{ $social->platform }}" class="h-5 w-5 {{ $social->platform === 'instagram' ? 'text-[#E4405F]' : ($social->platform === 'youtube' ? 'text-[#FF0000]' : 'text-slate-950') }}" />
                                            <h3 class="text-sm font-bold text-slate-900">10 Video Terakhir</h3>
                                            <span class="font-mono text-sm text-slate-400">{{ '@' . $social->username }}</span>
                                        </div>
                                    </div>

                                    <div class="my-1.5 flex-1 flex flex-col justify-between divide-y divide-slate-100 overflow-hidden pr-0.5">
                                        @if($social->contents->isNotEmpty())
                                            @foreach($social->contents as $content)
                                                <div class="flex-1 flex flex-col justify-center py-1">
                                                    {{-- Header: #Number Title here + ER badge aligned on top right --}}
                                                    <div class="flex items-center justify-between gap-2">
                                                        <div class="flex min-w-0 items-center gap-1.5 flex-1">
                                                            <span class="font-mono text-sm font-bold text-slate-400">
                                                                #{{ $content->sample_rank }}
                                                            </span>
                                                            <div class="min-w-0 flex-1">
                                                                @if($content->safe_content_url)
                                                                    <a
                                                                        href="{{ $content->safe_content_url }}"
                                                                        target="_blank"
                                                                        rel="noopener noreferrer"
                                                                        title="{{ $content->title ?: 'Lihat video' }}"
                                                                        class="line-clamp-1 text-sm font-semibold text-slate-800 transition-colors hover:text-primary hover:underline"
                                                                    >
                                                                        {{ $content->title ?: 'Video #' . $content->sample_rank }}
                                                                    </a>
                                                                @else
                                                                    <p class="line-clamp-1 text-sm font-semibold text-slate-800" title="{{ $content->title }}">
                                                                        {{ $content->title ?: 'Video #' . $content->sample_rank }}
                                                                    </p>
                                                                @endif
                                                            </div>
                                                        </div>

                                                        {{-- ER Text (Plain typography) --}}
                                                        <span class="shrink-0 font-mono text-sm font-semibold text-slate-700" title="Engagement Rate">
                                                            {{ number_format($content->engagement_rate, 2) }}% ER
                                                        </span>
                                                    </div>

                                                    {{-- Video stats using icons --}}
                                                    @php
                                                        $formatNum = function($num) {
                                                            if ($num >= 1_000_000) {
                                                                return round($num / 1_000_000, 1) . 'M';
                                                            }
                                                            if ($num >= 10_000) {
                                                                return round($num / 1_000, 1) . 'K';
                                                            }
                                                            if ($num >= 1_000) {
                                                                return round($num / 1_000, 1) . 'K';
                                                            }
                                                            return (string) $num;
                                                        };
                                                    @endphp
                                                    <div class="mt-0.5 flex items-center gap-3 font-mono text-sm text-slate-600">
                                                        {{-- Views --}}
                                                        <span class="inline-flex items-center gap-1 font-bold text-slate-900" title="{{ number_format($content->views) }} views">
                                                            <x-icon name="o-eye" class="h-3.5 w-3.5 text-slate-400" />
                                                            {{ $formatNum($content->views) }}
                                                        </span>

                                                        {{-- Likes --}}
                                                        <span class="inline-flex items-center gap-1 text-slate-700" title="{{ number_format($content->likes) }} likes">
                                                            <x-icon name="o-heart" class="h-3.5 w-3.5 text-rose-500" />
                                                            {{ $formatNum($content->likes) }}
                                                        </span>

                                                        {{-- Comments --}}
                                                        <span class="inline-flex items-center gap-1 text-slate-700" title="{{ number_format($content->comments_count) }} komentar">
                                                            <x-icon name="o-chat-bubble-oval-left" class="h-3.5 w-3.5 text-sky-500" />
                                                            {{ $formatNum($content->comments_count) }}
                                                        </span>

                                                        {{-- Shares --}}
                                                        @if($content->shares > 0 || $social->platform === 'tiktok')
                                                            <span class="inline-flex items-center gap-1 text-slate-700" title="{{ number_format($content->shares) }} shares">
                                                                <x-icon name="o-arrow-path-rounded-square" class="h-3.5 w-3.5 text-indigo-500" />
                                                                {{ $formatNum($content->shares) }}
                                                            </span>
                                                        @endif

                                                        {{-- Saves --}}
                                                        @if($content->saves > 0 || $social->platform === 'tiktok')
                                                            <span class="inline-flex items-center gap-1 text-slate-700" title="{{ number_format($content->saves) }} saves">
                                                                <x-icon name="o-bookmark" class="h-3.5 w-3.5 text-amber-500" />
                                                                {{ $formatNum($content->saves) }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endforeach
                                        @else
                                            <div class="flex h-48 flex-col items-center justify-center text-center text-sm text-slate-400">
                                                <x-icon name="o-video-camera" class="mb-2 h-7 w-7 text-slate-300" />
                                                <p>Belum ada data 10 konten tersimpan.</p>
                                                <p class="mt-1 text-xs">Klik ikon refresh di depan untuk scrape.</p>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div class="mt-2 flex items-center justify-between border-t border-slate-100 pt-2 text-xs text-slate-400">
                                    <span>Klik kartu untuk membalik kembali</span>
                                    <span class="inline-flex items-center gap-1 font-semibold text-primary">
                                        Ringkasan Metrik
                                        <x-icon name="o-arrow-path-rounded-square" class="h-3 w-3" />
                                    </span>
                                </div>
                            </article>
                        </div>
                    </div>
                @endforeach

                {{-- PLACEHOLDER CARDS FOR UNCONNECTED PLATFORMS --}}
                @foreach($remainingPlatforms as $platformKey => $pInfo)
                    <div class="h-[585px] w-full">
                        <div
                            wire:click="openAddPlatformModal('{{ $platformKey }}')"
                            class="group relative flex h-full flex-col items-center justify-center rounded-2xl border border-dashed border-slate-300/80 bg-slate-50/40 p-6 text-center transition-all hover:border-primary/40 hover:bg-primary/[0.03] cursor-pointer select-none"
                        >
                            {{-- Platform Icon Badge --}}
                            <div class="flex h-14 w-14 items-center justify-center rounded-2xl border border-slate-200/80 bg-white shadow-xs transition-transform group-hover:scale-110 group-hover:border-primary/30">
                                <x-platform-icon platform="{{ $platformKey }}" class="h-7 w-7 {{ $pInfo['color'] }}" />
                            </div>

                            <div class="mt-4">
                                <span class="text-xs font-mono uppercase tracking-wider text-slate-400">Slot Kosong</span>
                                <h3 class="mt-2 text-base font-bold text-slate-800 group-hover:text-primary transition-colors">
                                    Tambah Akun {{ $pInfo['name'] }}
                                </h3>
                                <p class="mt-1 max-w-[240px] text-sm leading-relaxed text-slate-400">
                                    Hubungkan profil {{ $pInfo['name'] }} untuk melihat metrik, estimasi CPM, dan sampel video.
                                </p>
                            </div>

                            <div class="mt-6 flex items-center gap-1.5 rounded-xl border border-dashed border-primary/40 bg-white px-3.5 py-2 text-sm font-bold text-primary shadow-2xs group-hover:bg-primary group-hover:text-white group-hover:border-transparent transition-all">
                                <x-icon name="o-plus-circle" class="h-4 w-4" />
                                <span>Hubungkan {{ $pInfo['name'] }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @if($kol->socials->isEmpty() && empty($remainingPlatforms))
            <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-10 text-center text-sm text-slate-500">Belum ada platform sosial yang terhubung.</div>
        @endif
    </section>

    {{-- CAMPAIGN HISTORY, LLM EVALUATIONS & INTERNAL NOTES --}}
    <section class="grid grid-cols-1 gap-5 lg:grid-cols-12 items-start">
        {{-- LEFT COLUMN (7 Cols): Campaign History + LLM Evaluations --}}
        <div class="space-y-5 lg:col-span-7">
            {{-- 1. Riwayat Kampanye & Deal --}}
            <div class="rounded-2xl border border-slate-200/80 bg-white shadow-xs overflow-hidden">
                <div class="flex items-center justify-between gap-2 border-b border-slate-100 px-5 py-3.5">
                    <div class="flex items-baseline gap-2">
                        <h2 class="text-sm font-bold text-slate-900">Riwayat Kampanye</h2>
                        <span class="font-mono text-sm tabular-nums text-slate-400">{{ $campaignDeals->count() }}</span>
                    </div>
                    <span class="text-xs text-slate-400">Rate, status deal &amp; progres task</span>
                </div>

                @if($campaignDeals->isEmpty())
                    <div class="px-5 py-7 text-center">
                        <p class="text-sm font-medium text-slate-500">Belum ada riwayat kampanye untuk KOL ini.</p>
                    </div>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach($campaignDeals as $deal)
                            @php
                                $activeTasks = $deal->tasks->where('status', '!=', 'cancelled');
                                $doneTasks = $activeTasks->whereIn('status', ['approved', 'published'])->count();
                                $totalTasks = $activeTasks->count();
                                $dealBadge = match ($deal->deal_status) {
                                    'deal_agreed', 'completed' => 'bg-emerald-50 text-emerald-700',
                                    'negotiating', 'product_sent', 'awaiting_draft' => 'bg-amber-50 text-amber-700',
                                    'rejected' => 'bg-rose-50 text-rose-700',
                                    default => 'bg-slate-100 text-slate-600',
                                };
                            @endphp
                            <div class="flex flex-col gap-2.5 px-5 py-3.5 hover:bg-slate-50/60 transition-colors sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if($deal->campaign)
                                            <a href="{{ route('campaigns.show', $deal->campaign_id) }}" class="text-sm font-bold text-slate-900 hover:text-primary truncate transition-colors">
                                                {{ $deal->campaign->name }}
                                            </a>
                                        @else
                                            <span class="text-sm font-bold text-slate-900">Kampanye</span>
                                        @endif
                                        <span class="rounded-md px-2 py-0.5 text-xs font-semibold capitalize {{ $dealBadge }}">
                                            {{ str_replace('_', ' ', $deal->deal_status ?: 'contacted') }}
                                        </span>
                                    </div>
                                    <div class="mt-1 flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-xs font-mono tabular-nums text-slate-500">
                                        <span>Rp{{ number_format((float) ($deal->agreed_rate ?? 0), 0, ',', '.') }}</span>
                                        <span class="text-slate-300">&middot;</span>
                                        <span>{{ $doneTasks }}/{{ $totalTasks }} task</span>
                                        @if($deal->sow_sent_at)
                                            <span class="text-slate-300">&middot;</span>
                                            <span class="text-emerald-700">SoW terkirim</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex items-center gap-1.5 shrink-0">
                                    <a
                                        href="{{ route('messages.index', ['kolId' => $kol->id, 'dealId' => $deal->id]) }}"
                                        class="btn btn-ghost btn-xs h-7 rounded-lg border border-slate-200/80 text-xs font-semibold text-slate-600 hover:border-primary/40 hover:text-primary gap-1"
                                    >
                                        <x-icon name="o-chat-bubble-left" class="h-3 w-3" />
                                        Room
                                    </a>
                                    <a
                                        href="{{ route('campaigns.pipeline', ['campaignId' => $deal->campaign_id]) }}"
                                        class="btn btn-ghost btn-xs h-7 rounded-lg text-xs font-medium text-slate-500 hover:text-slate-900"
                                    >
                                        Pipeline →
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- 2. Riwayat Evaluasi LLM & Rehire Score --}}
            <div class="rounded-2xl border border-slate-200/80 bg-white shadow-xs overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-3.5">
                    <div class="flex items-baseline gap-2">
                        <h2 class="text-sm font-bold text-slate-900">Evaluasi &amp; Rehire Score</h2>
                        <span class="font-mono text-sm tabular-nums text-slate-400">{{ $evaluations->count() }}</span>
                    </div>
                    @if($avgRehireScore !== null)
                        <div class="flex items-center gap-1.5 font-mono text-xs tabular-nums">
                            <span class="rounded-md px-2 py-0.5 font-bold {{ $avgRehireScore >= 75 ? 'bg-emerald-50 text-emerald-700' : ($avgRehireScore >= 50 ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700') }}">
                                Rehire {{ number_format($avgRehireScore, 1) }}/100
                            </span>
                            @if($avgComplianceScore !== null)
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 font-semibold text-slate-700">
                                    Brief {{ number_format($avgComplianceScore, 0) }}%
                                </span>
                            @endif
                        </div>
                    @else
                        <span class="text-xs text-slate-400">Hasil LLM Content Audit</span>
                    @endif
                </div>

                @if($evaluations->isEmpty())
                    <div class="px-5 py-7 text-center">
                        <p class="text-sm font-medium text-slate-500">Belum ada hasil evaluasi LLM untuk konten KOL ini.</p>
                    </div>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach($evaluations as $eval)
                            @php
                                $evalCampaign = $eval->content?->campaignKol?->campaign;
                                $rehire = (float) $eval->rehire_score;
                                $compliance = (float) $eval->brief_compliance_score;
                                $positivePct = $eval->sentiment_result['positive'] ?? null;
                                $rehireBadge = $rehire >= 75
                                    ? 'bg-emerald-50 text-emerald-700'
                                    : ($rehire >= 50 ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700');
                            @endphp
                            <div class="px-5 py-3.5 space-y-1.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2 min-w-0">
                                        <span class="text-sm font-bold text-slate-900 truncate">
                                            {{ $evalCampaign?->name ?? 'Audit Konten' }}
                                        </span>
                                        @if($eval->content?->platform)
                                            <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs uppercase text-slate-600">
                                                {{ $eval->content->platform }}
                                            </span>
                                        @endif
                                        <span class="text-xs font-mono text-slate-400">{{ $eval->created_at->format('d M Y') }}</span>
                                    </div>
                                    <div class="flex items-center gap-1.5 font-mono text-xs tabular-nums">
                                        <span class="rounded-md px-2 py-0.5 font-bold {{ $rehireBadge }}">
                                            Rehire {{ number_format($rehire, 0) }}
                                        </span>
                                        <span class="rounded-md bg-slate-100 px-2 py-0.5 font-semibold text-slate-700">
                                            Brief {{ number_format($compliance, 0) }}%
                                        </span>
                                        @if($positivePct !== null)
                                            <span class="rounded-md bg-emerald-50/70 px-2 py-0.5 font-semibold text-emerald-700">
                                                +{{ $positivePct }}%
                                            </span>
                                        @endif
                                    </div>
                                </div>
                                @if($eval->rehire_narrative)
                                    <p class="text-sm leading-relaxed text-slate-600">{{ $eval->rehire_narrative }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        {{-- RIGHT COLUMN (5 Cols): Catatan Internal Tim --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white shadow-xs overflow-hidden lg:col-span-5">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3.5">
                <div class="flex items-baseline gap-2">
                    <h2 class="text-sm font-bold text-slate-900">Catatan Internal</h2>
                    <span class="font-mono text-sm tabular-nums text-slate-400">{{ $notes->count() }}</span>
                </div>
                <span class="text-xs text-slate-400">Hanya tim internal</span>
            </div>

            {{-- Unified Composer --}}
            <form wire:submit="addNote" class="p-4 border-b border-slate-100">
                <div class="rounded-xl border border-slate-200/90 bg-slate-50/50 transition-all focus-within:bg-white focus-within:border-primary/50 focus-within:ring-2 focus-within:ring-primary/10">
                    <textarea
                        wire:model="newNote"
                        rows="2"
                        placeholder="Tulis catatan soal komunikasi, respons, atau karakter konten KOL..."
                        class="w-full resize-none border-0 bg-transparent px-3 pt-2.5 pb-1.5 text-sm leading-relaxed text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-0"
                    ></textarea>
                    <div class="flex items-center justify-end border-t border-slate-200/60 px-2.5 py-1.5">
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="addNote"
                            class="btn btn-outline btn-xs h-7 rounded-lg border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-700 hover:border-primary hover:bg-primary hover:text-white gap-1 active:scale-[0.97] transition-all"
                        >
                            <x-icon name="o-plus" class="h-3 w-3" wire:loading.remove wire:target="addNote" />
                            <span wire:loading wire:target="addNote" class="loading loading-spinner loading-xs"></span>
                            Simpan Catatan
                        </button>
                    </div>
                </div>
                @error('newNote') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
            </form>

            {{-- Notes List --}}
            <div class="divide-y divide-slate-100 max-h-[380px] overflow-y-auto">
                @forelse($notes as $note)
                    @php
                        $author = $note->user;
                        $authorAvatar = $author?->avatarUrl();
                        $canDelete = auth()->id() === $note->user_id || auth()->user()?->role === 'admin';
                    @endphp
                    <div class="px-5 py-3.5 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                @if($authorAvatar)
                                    <img src="{{ $authorAvatar }}" alt="{{ $author?->name }}" class="h-6 w-6 shrink-0 rounded-full object-cover border border-slate-200" />
                                @else
                                    <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 font-mono text-xs font-bold text-slate-600 border border-slate-200/80">
                                        {{ strtoupper(substr($author?->name ?? 'TM', 0, 2)) }}
                                    </span>
                                @endif
                                <span class="text-sm font-bold text-slate-800 truncate">{{ $author?->name ?? 'Tim' }}</span>
                                <span class="text-xs font-mono text-slate-400 shrink-0">{{ $note->created_at->diffForHumans() }}</span>
                            </div>

                            @if($canDelete)
                                <button
                                    type="button"
                                    wire:click="deleteNote('{{ $note->id }}')"
                                    title="Hapus catatan"
                                    class="text-slate-400 hover:text-rose-600 transition-colors p-1 rounded"
                                >
                                    <x-icon name="o-trash" class="h-3.5 w-3.5" />
                                </button>
                            @endif
                        </div>
                        <p class="text-sm leading-relaxed text-slate-700 whitespace-pre-line break-words pl-8">{{ $note->note }}</p>
                    </div>
                @empty
                    <div class="px-5 py-7 text-center text-sm text-slate-400">
                        Belum ada catatan internal untuk KOL ini.
                    </div>
                @endforelse
            </div>
        </div>
    </section>

    {{-- MODAL: TAMBAH PLATFORM SOSIAL BARU --}}
    <x-modal wire:model="showAddPlatformModal" maxWidth="md" class="backdrop-blur">
        <form wire:submit.prevent="saveNewPlatform" class="p-6">
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Tambah Akun Platform</h3>
                    <p class="text-sm text-slate-500">Hubungkan platform sosial ke profil <span class="font-semibold text-slate-800">{{ $kol->name }}</span>.</p>
                </div>
                <button type="button" wire:click="$set('showAddPlatformModal', false)" class="btn btn-ghost btn-xs btn-square text-slate-400">
                    <x-icon name="o-x-mark" class="h-4 w-4" />
                </button>
            </div>

            <div class="mt-4 space-y-3.5">
                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Platform <span class="text-primary">*</span></label>
                    <select wire:model="newPlatform" class="select select-bordered select-sm w-full text-sm font-semibold" required>
                        @foreach($remainingPlatforms as $pKey => $pData)
                            <option value="{{ $pKey }}">{{ $pData['name'] }}</option>
                        @endforeach
                    </select>
                    @error('newPlatform') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Username / Handle <span class="text-primary">*</span></label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center font-mono text-sm text-slate-400">@</span>
                        <input
                            type="text"
                            wire:model="newUsername"
                            placeholder="username_kreator"
                            class="input input-bordered input-sm w-full pl-8 font-mono text-sm font-bold text-slate-900"
                            required
                        />
                    </div>
                    @error('newUsername') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Rate Card Platform (Rp) <span class="text-xs font-normal text-slate-400">(Opsional, ikuti default bila kosong)</span></label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-slate-400">Rp</span>
                        <input
                            type="text"
                            x-on:input="let v = $event.target.value.replace(/\D/g, ''); $event.target.value = v ? new Intl.NumberFormat('id-ID').format(v) : '';"
                            wire:model="newRateCard"
                            placeholder="{{ $kol->rate_card > 0 ? number_format((float)$kol->rate_card, 0, ',', '.') : '15.000.000' }}"
                            class="input input-bordered input-sm w-full pl-9 font-mono text-sm font-bold text-slate-900"
                        />
                    </div>
                    @error('newRateCard') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="mt-6 flex items-center justify-end gap-2 border-t border-slate-100 pt-3">
                <button type="button" wire:click="$set('showAddPlatformModal', false)" class="btn btn-ghost btn-sm text-sm font-semibold">
                    Batal
                </button>
                <button type="submit" class="btn btn-primary btn-sm gap-1.5 text-sm font-semibold">
                    <x-icon name="o-check" class="h-4 w-4" />
                    Simpan Platform
                </button>
            </div>
        </form>
    </x-modal>

    {{-- MODAL ASSIGN TO CAMPAIGN --}}
    <x-modal wire:model="showAssignCampaignModal" title="Tugaskan ke Kampanye" class="backdrop-blur-sm">
        <form wire:submit.prevent="assignToCampaign" class="space-y-4">
            <p class="text-sm text-slate-500">
                Pilih kampanye aktif dan tentukan kesepakatan rate awal untuk kreator <span class="font-bold text-slate-800">{{ $kol->name }}</span>.
            </p>

            @if($availableCampaigns->isEmpty())
                <div class="rounded-xl border border-slate-200/80 bg-slate-50/75 p-6 text-center space-y-1.5 my-2">
                    <x-icon name="o-information-circle" class="mx-auto h-7 w-7 text-slate-400" />
                    <div class="text-sm font-bold text-slate-800">Semua Kampanye Sudah Terdaftar</div>
                    <p class="text-xs text-slate-500 max-w-xs mx-auto">
                        Kreator <span class="font-bold text-slate-700">{{ $kol->name }}</span> sudah terdaftar di seluruh kampanye aktif di Deal Pipeline.
                    </p>
                </div>
            @else
                <div class="space-y-3">
                    <div>
                        <label class="mb-1 block text-sm font-semibold text-slate-700">Pilih Kampanye <span class="text-primary">*</span></label>
                        <select wire:model="assignCampaignId" class="select select-bordered select-sm w-full text-sm font-semibold text-slate-800" required>
                            <option value="">-- Pilih Kampanye Aktif --</option>
                            @foreach($availableCampaigns as $camp)
                                <option value="{{ $camp->id }}">{{ $camp->name }} ({{ ucfirst($camp->status) }})</option>
                            @endforeach
                        </select>
                        @error('assignCampaignId') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-semibold text-slate-700">Tahapan Deal Awal</label>
                        <select wire:model="assignDealStatus" class="select select-bordered select-sm w-full text-sm font-semibold text-slate-800">
                            <option value="contacted">Contacted / Outreach</option>
                            <option value="negotiating">Negotiating Rate & Brief</option>
                            <option value="deal_agreed">Deal Agreed</option>
                            <option value="product_sent">Product Sent</option>
                            <option value="awaiting_draft">Awaiting Video Draft</option>
                        </select>
                        @error('assignDealStatus') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-sm font-semibold text-slate-700">Jumlah Task (VT)</label>
                            <input type="number" min="1" max="20" wire:model="assignTaskCount" class="input input-bordered input-sm w-full text-sm font-mono" />
                            @error('assignTaskCount') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-semibold text-slate-700">Platform Utama</label>
                            @php
                                $assignPlatforms = $kol->socials
                                    ->pluck('platform')
                                    ->map(fn ($p) => strtolower((string) $p))
                                    ->unique()
                                    ->values()
                                    ->all();
                                if (empty($assignPlatforms)) {
                                    $assignPlatforms = ['tiktok', 'instagram', 'youtube'];
                                }
                                $platformLabels = ['tiktok' => 'TikTok', 'instagram' => 'Instagram', 'youtube' => 'YouTube'];
                            @endphp
                            <select wire:model="assignPlatform" class="select select-bordered select-sm w-full text-sm font-semibold text-slate-800">
                                @foreach($assignPlatforms as $platKey)
                                    <option value="{{ $platKey }}">{{ $platformLabels[$platKey] ?? ucfirst($platKey) }}</option>
                                @endforeach
                            </select>
                            @error('assignPlatform') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-semibold text-slate-700">Agreed / Offered Rate (Rp)</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-slate-400">Rp</span>
                            <input
                                type="text"
                                x-on:input="let v = $event.target.value.replace(/\D/g, ''); $event.target.value = v ? new Intl.NumberFormat('id-ID').format(v) : '';"
                                wire:model="assignAgreedRate"
                                placeholder="Contoh: 15.000.000"
                                class="input input-bordered input-sm w-full pl-9 font-mono text-sm font-bold text-slate-900"
                            />
                        </div>
                        @error('assignAgreedRate') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        <span class="text-xs text-slate-400">Rate card standar KOL: Rp {{ number_format((float)$kol->rate_card, 0, ',', '.') }}</span>
                    </div>
                </div>
            @endif

            <div class="mt-6 flex items-center justify-end gap-2 border-t border-slate-100 pt-3">
                <button type="button" wire:click="$set('showAssignCampaignModal', false)" class="btn btn-ghost btn-sm text-sm font-semibold">
                    {{ $availableCampaigns->isEmpty() ? 'Tutup' : 'Batal' }}
                </button>
                @if(!$availableCampaigns->isEmpty())
                    <button type="submit" class="btn btn-primary btn-sm gap-1.5 text-sm font-semibold active:scale-[0.98] transition-transform duration-150 ease-out">
                        <x-icon name="o-check" class="h-4 w-4" />
                        Tugaskan ke Kampanye
                    </button>
                @endif
            </div>
        </form>
    </x-modal>
    </section>
</div>
