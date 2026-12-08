<div class="space-y-6">

    {{-- HEADER & ACTIONS --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 text-xs font-mono tracking-wider text-slate-400 uppercase">
                <span>KOL Operations / Directory</span>
                <span>&middot;</span>
                <span class="font-bold text-slate-600">{{ $kpiStats['total'] }} Terdaftar</span>
            </div>
            <h1 class="text-2xl font-black tracking-tight text-slate-900 mt-1">
                Database & Kurasi KOL
            </h1>
            <p class="text-sm sm:text-sm text-slate-500 mt-0.5">
                Katalog kreator multi-platform dengan metrik realtime, analisis CPM, dan tracking konten.
            </p>
        </div>

        <div class="flex items-center gap-2.5 self-start sm:self-auto">
            <x-button label="Tambah KOL Baru" icon="o-plus" class="btn-primary btn-sm font-semibold shadow-xs" wire:click="openCreateModal" />
        </div>
    </div>

    {{-- KPI METRICS CARDS (Operate Mode Overview) --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <x-stat-card label="Total Kreator" :value="number_format($kpiStats['total'])" sub="Multi-platform accounts" />
        <x-stat-card label="Worth It!" :value="number_format($kpiStats['worthIt'])" sub="CPM < Rp10.000" class="cursor-pointer" wire:click="filterByCpm('worth_it')" />
        <x-stat-card label="Bagus" :value="number_format($kpiStats['bagus'])" sub="CPM Rp10k - Rp16k" class="cursor-pointer" wire:click="filterByCpm('bagus')" />
        <x-stat-card label="Sample Terkirim" :value="number_format($kpiStats['sampleSent'])" sub="Pengiriman sample" />
    </div>

    {{-- SEARCH & FILTERS BAR (Toolbar) --}}
    <div class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs space-y-3.5">
        {{-- Searchbar stretching edge to edge on top --}}
        <div class="relative w-full">
            <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-slate-400">
                <x-icon name="o-magnifying-glass" class="h-4 w-4" />
            </span>
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari nama, WA, @username..."
                class="input input-bordered input-sm w-full pl-10 pr-9 text-sm font-medium placeholder:text-slate-400"
            />
            @if($search)
                <button type="button" wire:click="$set('search', '')" class="absolute inset-y-0 right-3 flex items-center text-slate-400 hover:text-slate-600">
                    <x-icon name="o-x-mark" class="h-3.5 w-3.5" />
                </button>
            @endif
        </div>

        {{-- Dropdowns with Checkboxes inside below searchbar --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 pt-1">
            {{-- Platform Filter (Dropdown with Checkboxes) --}}
            <div class="relative w-full" x-data="{ open: false }" @click.outside="open = false">
                <button
                    type="button"
                    @click="open = !open"
                    class="btn btn-sm w-full justify-between border border-slate-200 hover:border-slate-300 text-sm font-semibold focus:outline-none transition-colors"
                    :class="open ? 'bg-primary/5 text-primary border-primary/40' : 'bg-white text-slate-700'"
                >
                    <span class="truncate">
                        @if(empty($platformFilter))
                            Semua Platform
                        @else
                            Platform ({{ count($platformFilter) }})
                        @endif
                    </span>
                    <x-icon name="o-chevron-down" class="h-3.5 w-3.5 text-slate-400 shrink-0 transition-transform duration-150" x-bind:class="open ? 'rotate-180 text-primary' : ''" />
                </button>
                <div
                    x-show="open"
                    x-cloak
                    class="absolute left-0 top-full z-30 mt-1 w-full min-w-[200px] rounded-xl border border-slate-200 bg-white p-2 shadow-lg"
                >
                    <div class="space-y-1">
                        @foreach(['instagram' => 'Instagram', 'tiktok' => 'TikTok', 'youtube' => 'YouTube'] as $val => $label)
                            <label class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg hover:bg-slate-50 cursor-pointer select-none text-sm">
                                <input
                                    type="checkbox"
                                    value="{{ $val }}"
                                    wire:model.live="platformFilter"
                                    class="checkbox checkbox-primary checkbox-xs rounded"
                                />
                                <span class="font-medium text-slate-700">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Tier Filter (Dropdown with Checkboxes) --}}
            <div class="relative w-full" x-data="{ open: false }" @click.outside="open = false">
                <button
                    type="button"
                    @click="open = !open"
                    class="btn btn-sm w-full justify-between border border-slate-200 hover:border-slate-300 text-sm font-semibold focus:outline-none transition-colors"
                    :class="open ? 'bg-primary/5 text-primary border-primary/40' : 'bg-white text-slate-700'"
                >
                    <span class="truncate">
                        @if(empty($tierFilter))
                            Semua Tier Followers
                        @else
                            Tier ({{ count($tierFilter) }})
                        @endif
                    </span>
                    <x-icon name="o-chevron-down" class="h-3.5 w-3.5 text-slate-400 shrink-0 transition-transform duration-150" x-bind:class="open ? 'rotate-180 text-primary' : ''" />
                </button>
                <div
                    x-show="open"
                    x-cloak
                    class="absolute left-0 top-full z-30 mt-1 w-full min-w-[220px] max-h-60 overflow-y-auto rounded-xl border border-slate-200 bg-white p-2 shadow-lg"
                >
                    <div class="space-y-1">
                        @foreach([
                            'nano' => 'Nano (< 10k)',
                            'micro_b' => 'Mikro B (10k - 50k)',
                            'micro_a' => 'Mikro A (50k - 100k)',
                            'middle_b' => 'Middle B (100k - 250k)',
                            'middle_a' => 'Middle A (250k - 500k)',
                            'macro_b' => 'Makro B (500k - 750k)',
                            'macro_a' => 'Makro A (750k - 1M)',
                            'mega' => 'Mega (1M - 2M)',
                            'super_mega' => 'Super Mega (> 2M)'
                        ] as $val => $label)
                            <label class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg hover:bg-slate-50 cursor-pointer select-none text-sm">
                                <input
                                    type="checkbox"
                                    value="{{ $val }}"
                                    wire:model.live="tierFilter"
                                    class="checkbox checkbox-primary checkbox-xs rounded"
                                />
                                <span class="font-medium text-slate-700">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- CPM Status Filter (Dropdown with Checkboxes) --}}
            <div class="relative w-full" x-data="{ open: false }" @click.outside="open = false">
                <button
                    type="button"
                    @click="open = !open"
                    class="btn btn-sm w-full justify-between border border-slate-200 hover:border-slate-300 text-sm font-semibold focus:outline-none transition-colors"
                    :class="open ? 'bg-primary/5 text-primary border-primary/40' : 'bg-white text-slate-700'"
                >
                    <span class="truncate">
                        @if(empty($cpmFilter))
                            Semua Status Kelayakan
                        @else
                            Kelayakan ({{ count($cpmFilter) }})
                        @endif
                    </span>
                    <x-icon name="o-chevron-down" class="h-3.5 w-3.5 text-slate-400 shrink-0 transition-transform duration-150" x-bind:class="open ? 'rotate-180 text-primary' : ''" />
                </button>
                <div
                    x-show="open"
                    x-cloak
                    class="absolute left-0 top-full z-30 mt-1 w-full min-w-[240px] rounded-xl border border-slate-200 bg-white p-2 shadow-lg"
                >
                    <div class="space-y-1">
                        @foreach([
                            'worth_it' => 'Worth It! (< Rp10k)',
                            'bagus' => 'Bagus (Rp10k - Rp16k)',
                            'ok' => 'OK (Rp16k - Rp30k)',
                            'perlu_diperbaiki' => 'Perlu Perbaikan (Rp30k - Rp45k)',
                            'gagal' => 'Gagal (≥ Rp45k)'
                        ] as $val => $label)
                            <label class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg hover:bg-slate-50 cursor-pointer select-none text-sm">
                                <input
                                    type="checkbox"
                                    value="{{ $val }}"
                                    wire:model.live="cpmFilter"
                                    class="checkbox checkbox-primary checkbox-xs rounded"
                                />
                                <span class="font-medium text-slate-700">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Status Aktif Filter (Dropdown) --}}
            <select
                wire:model.live="statusFilter"
                class="select select-bordered select-sm w-full text-sm font-semibold text-slate-700 bg-white"
            >
                <option value="">Semua Status Aktif</option>
                <option value="1">Aktif</option>
                <option value="0">Nonaktif</option>
            </select>
        </div>

        @if($search || !empty($tierFilter) || !empty($cpmFilter) || !empty($platformFilter) || $statusFilter !== '')
            <div class="flex items-center justify-between border-t border-slate-100 pt-2.5 text-sm">
                <div class="flex flex-wrap items-center gap-1.5 text-slate-500">
                    <span class="text-xs font-semibold text-slate-400">Filter Aktif:</span>
                    @if($search)
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-mono bg-slate-100 text-slate-700 border border-slate-200/80">Keyword: "{{ $search }}"</span>
                    @endif
                    @foreach($platformFilter as $p)
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-mono bg-slate-100 text-slate-700 border border-slate-200/80">{{ ucfirst($p) }}</span>
                    @endforeach
                    @foreach($tierFilter as $t)
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-mono bg-slate-100 text-slate-700 border border-slate-200/80">{{ str_replace('_', ' ', strtoupper($t)) }}</span>
                    @endforeach
                    @foreach($cpmFilter as $c)
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-mono bg-slate-100 text-slate-700 border border-slate-200/80">{{ str_replace('_', ' ', strtoupper($c)) }}</span>
                    @endforeach
                    @if($statusFilter === '1')
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-mono bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            Aktif
                        </span>
                    @elseif($statusFilter === '0')
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-xs font-mono bg-slate-50 text-slate-600 border border-slate-200/80">
                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                            Nonaktif
                        </span>
                    @endif
                </div>
                <button type="button" wire:click="resetFilters" class="text-sm font-semibold text-rose-600 hover:underline">
                    Reset Filter
                </button>
            </div>
        @endif
    </div>

    {{-- KOL TABLE --}}
    <div class="card-refined overflow-visible border border-slate-200/90 shadow-sm bg-white relative">
        {{-- Loading Top Bar (Instant 0ms Visual Feedback) --}}
        <div wire:loading.delay.shortest class="absolute inset-x-0 top-0 h-0.5 bg-primary animate-pulse z-20 rounded-t-xl"></div>

        <div class="overflow-x-auto lg:overflow-visible">
            <table class="table w-full table-fixed min-w-[920px] text-sm">
                <thead>
                    <tr class="bg-slate-50/90 border-b border-slate-200 text-slate-500 font-bold uppercase tracking-wider text-xs select-none h-11">
                        {{-- Kolom 1: KOL / Kreator (24%) - Left --}}
                        <th class="w-[24%] px-4 py-3 text-left cursor-pointer hover:text-slate-900 transition-colors" wire:click="sort('name')">
                            <span class="inline-flex items-center gap-1.5">
                                KOL / Kreator
                                @if($sortBy === 'name')
                                    <x-icon name="{{ $sortDir === 'asc' ? 'o-chevron-up' : 'o-chevron-down' }}" class="h-3 w-3 text-primary" />
                                @endif
                            </span>
                        </th>
                        {{-- Kolom 2: Platform (11%) - Center --}}
                        <th class="w-[11%] px-4 py-3 text-center">
                            <span>Platform</span>
                        </th>
                        {{-- Kolom 3: Followers (11%) - Center --}}
                        <th class="w-[11%] px-4 py-3 text-center cursor-pointer hover:text-slate-900 transition-colors" wire:click="sort('follower_count')">
                            <span class="inline-flex items-center justify-center gap-1.5">
                                Followers
                                @if($sortBy === 'follower_count')
                                    <x-icon name="{{ $sortDir === 'asc' ? 'o-chevron-up' : 'o-chevron-down' }}" class="h-3 w-3 text-primary" />
                                @endif
                            </span>
                        </th>
                        {{-- Kolom 4: Rate Card (12%) - Center --}}
                        <th class="w-[12%] px-4 py-3 text-center cursor-pointer hover:text-slate-900 transition-colors" wire:click="sort('rate_card')">
                            <span class="inline-flex items-center justify-center gap-1.5">
                                Rate Card
                                @if($sortBy === 'rate_card')
                                    <x-icon name="{{ $sortDir === 'asc' ? 'o-chevron-up' : 'o-chevron-down' }}" class="h-3 w-3 text-primary" />
                                @endif
                            </span>
                        </th>
                        {{-- Kolom 5: CPM/CPV (13%) - Center --}}
                        <th class="w-[13%] px-4 py-3 text-center cursor-pointer hover:text-slate-900 transition-colors" wire:click="sort('cpm_calculated')">
                            <span class="inline-flex items-center justify-center gap-1.5">
                                CPM / CPV
                                @if($sortBy === 'cpm_calculated')
                                    <x-icon name="{{ $sortDir === 'asc' ? 'o-chevron-up' : 'o-chevron-down' }}" class="h-3 w-3 text-primary" />
                                @endif
                            </span>
                        </th>
                        {{-- Kolom 6: Status Kelayakan (13%) - Center --}}
                        <th class="w-[13%] px-4 py-3 text-center">
                            <span>Status Kelayakan</span>
                        </th>
                        {{-- Kolom 7: Status Aktif (11%) - Center --}}
                        <th class="w-[11%] px-4 py-3 text-center">
                            <span>Status</span>
                        </th>
                        {{-- Kolom 8: Aksi (5%) - Right --}}
                        <th class="w-[5%] px-4 py-3 text-right">
                            <span>Aksi</span>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 transition-opacity duration-150" wire:loading.class="opacity-40 pointer-events-none">
                    @forelse ($kols as $kol)
                        <tr class="table-row-hover group transition-colors">
                            {{-- NAME & PERSONA & REAL NAME --}}
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="avatar placeholder shrink-0">
                                        @php $kolAvatarUrl = $kol->avatarUrl(); @endphp
                                        @if($kolAvatarUrl)
                                            <div class="w-8 h-8 rounded-full overflow-hidden border border-slate-200/80">
                                                <img src="{{ $kolAvatarUrl }}" alt="{{ $kol->name }}" class="w-full h-full object-cover" />
                                            </div>
                                        @else
                                            <div class="bg-slate-100 text-slate-600 border border-slate-200/80 rounded-full w-8 h-8 flex items-center justify-center font-mono text-sm font-bold">
                                                <span>{{ strtoupper(substr($kol->name, 0, 2)) }}</span>
                                            </div>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <a href="{{ route('kols.show', $kol->id) }}" class="font-bold text-slate-900 text-sm hover:text-primary transition-colors cursor-pointer block truncate" title="{{ $kol->name }}">
                                            {{ $kol->name }}
                                        </a>
                                        <div class="text-xs font-mono text-slate-400">
                                            {{ $kol->phone ?: 'Belum ada kontak' }}
                                        </div>
                                    </div>
                                </div>
                            </td>

                            {{-- PLATFORM ICONS ONLY (Exact same clean square buttons as before) --}}
                            <td class="px-4 py-3 whitespace-nowrap text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    @forelse($kol->socials as $social)
                                        @php
                                            $platformLabel = ucfirst($social->platform);
                                        @endphp
                                        <x-mary-popover position="top-start" offset="8">
                                            <x-slot:trigger>
                                                <a
                                                    href="{{ $social->safe_profile_url ?? '#' }}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    aria-label="Buka profil {{ $platformLabel }} {{ '@' . $social->username }}"
                                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white transition-colors duration-150 hover:border-primary/40 hover:bg-primary/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/40"
                                                >
                                                    <x-platform-icon platform="{{ $social->platform }}" class="h-4 w-4 {{ $social->platform === 'instagram' ? 'text-[#E4405F]' : ($social->platform === 'youtube' ? 'text-[#FF0000]' : 'text-slate-950') }}" />
                                                </a>
                                            </x-slot:trigger>

                                            <x-slot:content class="min-w-44 p-3 text-left">
                                                <div class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ $platformLabel }}</div>
                                                <a href="{{ $social->safe_profile_url ?? '#' }}" target="_blank" rel="noopener noreferrer" class="mt-0.5 block font-mono text-sm font-semibold text-primary hover:underline">
                                                    {{ '@' . $social->username }} ↗
                                                </a>
                                                <div class="mt-1 font-mono text-xs text-slate-500">
                                                    {{ number_format($social->follower_count ?? $kol->follower_count ?? 0) }} followers
                                                </div>
                                                @if($social->rate_card > 0)
                                                    <div class="mt-1 font-mono text-xs text-primary font-bold">
                                                        Rate: Rp{{ number_format($social->rate_card, 0, ',', '.') }}
                                                    </div>
                                                @endif
                                            </x-slot:content>
                                        </x-mary-popover>
                                    @empty
                                        <span class="text-slate-400 italic text-sm">Belum terhubung</span>
                                    @endforelse
                                </div>
                            </td>

                            {{-- FOLLOWERS & TIER --}}
                            <td class="px-4 py-3 whitespace-nowrap text-center">
                                <div class="font-bold font-mono text-slate-800">
                                    {{ number_format($kol->follower_count ?? 0) }}
                                </div>
                                <span class="text-xs font-mono uppercase tracking-wider text-slate-400 font-semibold block mt-0.5">
                                    {{ str_replace('_', ' ', $kol->tier ?? 'Nano') }}
                                </span>
                            </td>

                            {{-- RATE CARD --}}
                            <td class="px-4 py-3 font-mono font-semibold text-slate-900 whitespace-nowrap text-center">
                                @if($kol->rate_card > 0)
                                    Rp{{ number_format($kol->rate_card, 0, ',', '.') }}
                                @else
                                    <span class="text-slate-400 italic">Belum ada</span>
                                @endif
                            </td>

                            {{-- CPM / CPV --}}
                            <td class="px-4 py-3 whitespace-nowrap text-center">
                                @if($kol->cpm_calculated > 0)
                                    @php
                                        // CPM formatting
                                        $cpmVal = (float) $kol->cpm_calculated;
                                        if ($cpmVal >= 1000000) {
                                            $cpmFormatted = 'Rp' . rtrim(rtrim(number_format($cpmVal / 1000000, 1, ',', '.'), '0'), ',') . 'M';
                                        } elseif ($cpmVal >= 1000) {
                                            $cpmFormatted = 'Rp' . rtrim(rtrim(number_format($cpmVal / 1000, 1, ',', '.'), '0'), ',') . 'k';
                                        } else {
                                            $cpmFormatted = 'Rp' . number_format($cpmVal, 0, ',', '.');
                                        }

                                        // CPV formatting
                                        $cpvVal = (float) ($kol->cpv_calculated ?? ($cpmVal / 1000));
                                        if ($cpvVal >= 1000000) {
                                            $cpvFormatted = 'Rp' . rtrim(rtrim(number_format($cpvVal / 1000000, 1, ',', '.'), '0'), ',') . 'M';
                                        } elseif ($cpvVal >= 1000) {
                                            $cpvFormatted = 'Rp' . rtrim(rtrim(number_format($cpvVal / 1000, 1, ',', '.'), '0'), ',') . 'k';
                                        } else {
                                            $cpvFormatted = 'Rp' . number_format($cpvVal, 2, ',', '.');
                                        }

                                        $detailTooltip = 'CPM: Rp' . number_format($cpmVal, 0, ',', '.') . ' | CPV: Rp' . number_format($cpvVal, 2, ',', '.');
                                    @endphp
                                    <div
                                        class="cursor-help inline-flex flex-col items-center"
                                        title="{{ $detailTooltip }}"
                                    >
                                        <div class="font-mono font-bold text-slate-900 text-sm">
                                            {{ $cpmFormatted }}
                                            <span class="font-mono font-bold text-slate-900 text-sm">/ {{ $cpvFormatted }}</span>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-slate-400 italic font-mono">-</span>
                                @endif
                            </td>

                            {{-- STATUS KELAYAKAN (Plain Typography & Glyph) --}}
                            <td class="px-4 py-3 whitespace-nowrap text-center text-sm">
                                @if($kol->cpm_status === 'worth_it')
                                    <span class="font-semibold text-emerald-600">✓ Layak</span>
                                @elseif($kol->cpm_status === 'bagus')
                                    <span class="font-medium text-slate-800">✓ Bagus</span>
                                @elseif($kol->cpm_status === 'ok')
                                    <span class="font-medium text-slate-600">· Cukup</span>
                                @elseif($kol->cpm_status === 'perlu_diperbaiki')
                                    <span class="font-medium text-amber-600">! Evaluasi</span>
                                @elseif($kol->cpm_status === 'gagal')
                                    <span class="font-medium text-rose-600">✕ Gagal</span>
                                @else
                                    <span class="text-slate-300 font-mono">—</span>
                                @endif
                            </td>

                            {{-- STATUS AKTIF (Mini Switch Toggle) --}}
                            <td class="px-4 py-3 whitespace-nowrap text-center">
                                <button
                                    type="button"
                                    wire:click="toggleActive('{{ $kol->id }}')"
                                    role="switch"
                                    aria-checked="{{ $kol->is_active ? 'true' : 'false' }}"
                                    class="relative inline-flex h-4 w-7 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none {{ $kol->is_active ? 'bg-primary' : 'bg-slate-200' }}"
                                    title="{{ $kol->is_active ? 'Status: Aktif (Klik untuk nonaktifkan)' : 'Status: Nonaktif (Klik untuk aktifkan)' }}"
                                >
                                    <span class="pointer-events-none inline-block h-3 w-3 transform rounded-full bg-white shadow-xs transition duration-200 ease-in-out {{ $kol->is_active ? 'translate-x-3' : 'translate-x-0' }}"></span>
                                </button>
                            </td>

                            {{-- ACTIONS (Dropdown Menu) --}}
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <div class="dropdown dropdown-end {{ ($loop->count > 3 && $loop->iteration > ($loop->count - 3)) ? 'dropdown-top' : '' }}">
                                    <button
                                        tabindex="0"
                                        type="button"
                                        class="btn btn-ghost btn-square btn-xs text-slate-500 hover:text-slate-800 hover:bg-slate-100"
                                        title="Menu Aksi"
                                        aria-label="Aksi untuk {{ $kol->name }}"
                                    >
                                        <x-icon name="o-ellipsis-vertical" class="w-4 h-4" />
                                    </button>
                                    <ul
                                        tabindex="0"
                                        class="dropdown-content z-50 menu p-1.5 shadow-xl bg-white rounded-xl border border-slate-200/80 w-48 text-sm font-medium space-y-0.5"
                                    >
                                        <li>
                                            <button
                                                type="button"
                                                wire:click="openAssignCampaignModal('{{ $kol->id }}')"
                                                class="hover:text-primary text-slate-700"
                                            >
                                                <x-icon name="o-megaphone" class="w-3.5 h-3.5 text-primary" />
                                                Tambah ke Campaign
                                            </button>
                                        </li>
                                        <li>
                                            <a href="{{ route('kols.show', $kol->id) }}" class="hover:text-slate-900 text-slate-700">
                                                <x-icon name="o-eye" class="w-3.5 h-3.5 text-slate-500" />
                                                Lihat Profil Lengkap
                                            </a>
                                        </li>
                                        @if(auth()->user()?->role === 'admin')
                                            <li>
                                                <button
                                                    type="button"
                                                    wire:click="openEditModal('{{ $kol->id }}')"
                                                    class="hover:text-slate-900 text-slate-700"
                                                >
                                                    <x-icon name="o-pencil-square" class="w-3.5 h-3.5 text-slate-500" />
                                                    Edit Data KOL
                                                </button>
                                            </li>
                                        @endif
                                        <li>
                                            <button
                                                type="button"
                                                wire:click="openNotes('{{ $kol->id }}')"
                                                class="hover:text-slate-900 text-slate-700"
                                            >
                                                <x-icon name="o-chat-bubble-bottom-center-text" class="w-3.5 h-3.5 text-slate-500" />
                                                Catatan Tim ({{ $kol->notes->count() }})
                                            </button>
                                        </li>
                                        @if(auth()->user()?->role === 'admin')
                                            <div class="divider my-0.5"></div>
                                            <li>
                                                <button
                                                    type="button"
                                                    wire:click="confirmDelete('{{ $kol->id }}')"
                                                    class="text-rose-600 hover:bg-rose-50"
                                                >
                                                    <x-icon name="o-trash" class="w-3.5 h-3.5 text-rose-500" />
                                                    Hapus KOL
                                                </button>
                                            </li>
                                        @endif
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-12 text-slate-400">
                                <x-icon name="o-user-group" class="w-10 h-10 mx-auto mb-2 opacity-40" />
                                <p class="text-sm font-semibold text-slate-600">Belum ada data KOL yang sesuai filter.</p>
                                <p class="text-sm text-slate-400 mt-0.5">Klik tombol "Tambah KOL Baru" untuk mendaftarkan kreator pertama Anda.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- TABLE FOOTER: PAGINATION & ROWS-PER-PAGE --}}
        <div class="px-5 py-3 border-t border-slate-200/80 bg-slate-50/60 flex flex-col sm:flex-row items-center justify-between gap-3.5 select-none">
            {{-- Left: Item Counts --}}
            <div class="text-sm text-slate-500 font-medium">
                @if($kols->total() > 0)
                    Menampilkan <span class="font-bold text-slate-800">{{ $kols->firstItem() }}</span>–<span class="font-bold text-slate-800">{{ $kols->lastItem() }}</span> dari <span class="font-bold text-slate-800">{{ $kols->total() }}</span> kreator
                @else
                    Menampilkan <span class="font-bold text-slate-800">0</span> kreator
                @endif
            </div>

            {{-- Right: Per-Page Selector & Pagination Controls --}}
            <div class="flex flex-wrap items-center gap-3 sm:gap-4">
                {{-- Per Page Selector --}}
                <div class="flex items-center gap-2 text-sm text-slate-500">
                    <span class="font-medium">Baris per halaman:</span>
                    <select
                        wire:model.live="perPage"
                        class="select select-bordered select-xs h-8 pl-2.5 pr-7 text-sm font-semibold text-slate-700 bg-white"
                    >
                        <option value="10">10</option>
                        <option value="20">20</option>
                        <option value="50">50</option>
                    </select>
                </div>

                @if($kols->hasPages())
                    <div class="h-4 w-px bg-slate-200 hidden sm:block"></div>

                    {{-- Clean Custom Pagination Buttons --}}
                    {{ $kols->links('livewire.components.pagination', data: ['scrollTo' => false]) }}
                @endif
            </div>
        </div>
    </div>

    {{-- MODAL: TAMBAH / EDIT KOL --}}
    <x-modal wire:model="showCreateModal" wire:ignore.self class="backdrop-blur-sm" box-class="max-w-3xl w-full p-0 overflow-hidden rounded-2xl shadow-2xl border border-slate-200/80">
        <form wire:submit.prevent="saveKol" class="flex flex-col max-h-[88vh] bg-white">
            {{-- Sticky Header --}}
            <div class="border-b border-slate-200/80 bg-white px-6 py-4 pr-14 shrink-0">
                <h2 class="text-lg font-extrabold tracking-tight text-slate-900">
                    {{ $isEditing ? 'Edit Profil KOL' : 'Tambah KOL Baru' }}
                </h2>
                <p class="mt-0.5 text-sm text-slate-500">
                    {{ $isEditing ? 'Perbarui identitas kreator, akun platform, kurasi internal, dan rate card.' : 'Daftarkan identitas kreator dan akun platform. Data performa dapat disinkronkan setelah tersimpan.' }}
                </p>
            </div>

            {{-- Scrollable Body --}}
            <div class="flex-1 overflow-y-auto px-6 py-5 space-y-6">
                {{-- Section 1: Identitas Kreator --}}
                <section class="space-y-4">
                    <div>
                        <h3 class="text-sm font-bold uppercase tracking-wider text-slate-500">Identitas & Kurasi</h3>
                    </div>

                    {{-- Avatar Upload Row --}}
                    <div class="flex items-center gap-4">
                        @if ($avatar && method_exists($avatar, 'isPreviewable') && $avatar->isPreviewable())
                            <img src="{{ $avatar->temporaryUrl() }}" alt="Preview Foto KOL" class="h-14 w-14 rounded-full object-cover border border-slate-200 shrink-0" />
                        @elseif ($existingAvatarUrl)
                            <img src="{{ $existingAvatarUrl }}" alt="Foto KOL" class="h-14 w-14 rounded-full object-cover border border-slate-200 shrink-0" />
                        @else
                            <div class="h-14 w-14 rounded-full bg-slate-50 text-slate-400 border border-dashed border-slate-300 flex items-center justify-center shrink-0">
                                <x-icon name="o-user" class="w-6 h-6" />
                            </div>
                        @endif
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <label for="kol-avatar-upload" class="btn btn-outline btn-xs border-slate-300 text-slate-700 hover:bg-slate-50 cursor-pointer active:scale-[0.97] transition-transform duration-150 ease-out">
                                    <x-icon name="o-camera" class="w-3.5 h-3.5" />
                                    Pilih Foto Profil
                                </label>
                                <input id="kol-avatar-upload" type="file" wire:model="avatar" accept="image/png,image/jpeg,image/webp" class="hidden" />
                                @if ($avatar || $existingAvatarUrl)
                                    <button type="button" wire:click="removeKolAvatar" class="btn btn-ghost btn-xs text-rose-600 hover:bg-rose-50 active:scale-[0.97] transition-transform duration-150 ease-out">
                                        Hapus
                                    </button>
                                @endif
                            </div>
                            <p class="mt-1.5 text-xs text-slate-400">Opsional · JPG, PNG, atau WebP maks 2 MB.</p>
                            @error('avatar') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- Basic Fields (Balanced 2x2 Grid) --}}
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="create-kol-name" class="mb-1.5 block text-sm font-semibold text-slate-700">
                                Nama Panggung / Akun KOL <span class="text-rose-500">*</span>
                            </label>
                            <input
                                id="create-kol-name"
                                type="text"
                                wire:model="name"
                                placeholder="mis. Bubur Ayam Racer / Den Dimas"
                                class="input input-bordered input-sm w-full text-sm rounded-lg focus:outline-primary"
                                required
                            />
                            @error('name') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="create-kol-real-name" class="mb-1.5 block text-sm font-semibold text-slate-700">
                                Nama Asli KTP / Invoice <span class="font-normal text-slate-400">(Internal)</span>
                            </label>
                            <input
                                id="create-kol-real-name"
                                type="text"
                                wire:model="real_name"
                                placeholder="mis. Den Dimas Nugroho"
                                class="input input-bordered input-sm w-full text-sm rounded-lg focus:outline-primary"
                            />
                        </div>

                        <div>
                            <label for="create-kol-phone" class="mb-1.5 block text-sm font-semibold text-slate-700">Nomor WhatsApp / Telepon</label>
                            <input
                                id="create-kol-phone"
                                type="text"
                                wire:model="phone"
                                placeholder="mis. 08123456789"
                                class="input input-bordered input-sm w-full font-mono text-sm rounded-lg focus:outline-primary"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label for="create-kol-email" class="mb-1.5 block text-sm font-semibold text-slate-700">
                                Email KOL / Akun Portal <span class="font-normal text-slate-400">(Sinkron otomatis jika akun portal tertaut)</span>
                            </label>
                            <input
                                id="create-kol-email"
                                type="email"
                                wire:model="email"
                                placeholder="mis. kreator@gmail.com"
                                class="input input-bordered input-sm w-full font-mono text-sm rounded-lg focus:outline-primary"
                            />
                            @error('email') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label for="create-kol-rate-card" class="mb-1.5 block text-sm font-semibold text-slate-700">Default Rate Card (Rp)</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm font-medium text-slate-400">Rp</span>
                                <input
                                    id="create-kol-rate-card"
                                    type="text"
                                    wire:model="rate_card"
                                    x-on:input="let v = $event.target.value.replace(/\D/g, ''); $event.target.value = v ? new Intl.NumberFormat('id-ID').format(v) : '';"
                                    placeholder="15.000.000"
                                    class="input input-bordered input-sm w-full pl-9 font-mono text-sm font-semibold text-slate-900 rounded-lg focus:outline-primary"
                                />
                            </div>
                        </div>
                    </div>

                    {{-- Persona & Produk Rekomendasi --}}
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 pt-1">
                        <div>
                            <x-searchable-multi-select
                                label="KOL Persona (Database)"
                                placeholder="Pilih persona..."
                                search-placeholder="Cari persona..."
                                :items="$availablePersonas"
                                :selected="$selectedPersonaIds"
                                model="selectedPersonaIds"
                            />
                        </div>
                        <div>
                            <x-searchable-multi-select
                                label="Rekomendasi Produk (Sampel)"
                                placeholder="Pilih produk..."
                                search-placeholder="Cari produk..."
                                :items="$availableProducts"
                                :selected="$selectedProductIds"
                                model="selectedProductIds"
                                :show-price="true"
                            />
                        </div>
                    </div>
                </section>

                {{-- Section 2: Akun Platform & Rate Card --}}
                <section
                    x-data="{
                        accounts: $wire.entangle('accounts'),
                        platforms: [
                            { value: 'tiktok', label: 'TikTok' },
                            { value: 'instagram', label: 'Instagram' },
                            { value: 'youtube', label: 'YouTube' },
                        ],
                        addAccount() {
                            const used = this.accounts.map(account => account.platform);
                            const next = this.platforms.find(platform => !used.includes(platform.value));
                            if (next) this.accounts.push({ platform: next.value, username: '', rate_card: null });
                        },
                        removeAccount(index) {
                            if (this.accounts.length > 1) this.accounts.splice(index, 1);
                        },
                    }"
                    class="border-t border-slate-100 pt-5 space-y-3.5"
                >
                    <div class="flex items-center justify-between gap-4">
                        <div>
                            <h3 class="text-sm font-bold uppercase tracking-wider text-slate-500">Akun Platform & Rate Card</h3>
                            <p class="mt-0.5 text-xs text-slate-500">Atur handle dan rate card spesifik per platform (kosongkan jika mengikuti default).</p>
                        </div>
                        <button
                            type="button"
                            x-on:click="addAccount()"
                            x-bind:disabled="accounts.length >= 3"
                            class="btn btn-outline btn-xs shrink-0 gap-1 border-slate-300 text-slate-700 hover:bg-slate-50 disabled:opacity-40 active:scale-[0.97] transition-transform duration-150 ease-out"
                        >
                            <x-icon name="o-plus" class="h-3.5 w-3.5" />
                            Tambah Platform
                        </button>
                    </div>

                    <div class="space-y-2.5">
                        <template x-for="(account, index) in accounts" :key="index">
                            <div class="rounded-xl border border-slate-200/90 bg-slate-50/50 p-3">
                                <div class="grid grid-cols-1 items-end gap-3 sm:grid-cols-[135px_1fr_165px_auto]">
                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-slate-700">Platform <span class="text-rose-500">*</span></label>
                                        <select x-model="account.platform" class="select select-bordered select-sm w-full text-sm font-semibold rounded-lg" required>
                                            <template x-for="platform in platforms" :key="platform.value">
                                                <option :value="platform.value" x-text="platform.label" :disabled="accounts.some((item, itemIndex) => itemIndex !== index && item.platform === platform.value)"></option>
                                            </template>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-slate-700">Username / Handle <span class="text-rose-500">*</span></label>
                                        <div class="relative">
                                            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-slate-400">@</span>
                                            <input type="text" x-model="account.username" placeholder="username" class="input input-bordered input-sm w-full pl-7 font-mono text-sm rounded-lg" required />
                                        </div>
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-xs font-semibold text-slate-700">Rate Card Khusus</label>
                                        <div class="relative">
                                            <span class="pointer-events-none absolute inset-y-0 left-2.5 flex items-center text-xs font-medium text-slate-400">Rp</span>
                                            <input
                                                type="text"
                                                x-model="account.rate_card"
                                                x-on:input="let v = $event.target.value.replace(/\D/g, ''); $event.target.value = v ? new Intl.NumberFormat('id-ID').format(v) : '';"
                                                placeholder="Ikuti default"
                                                class="input input-bordered input-sm w-full pl-8 font-mono text-sm rounded-lg"
                                            />
                                        </div>
                                    </div>

                                    <button
                                        type="button"
                                        x-show="accounts.length > 1"
                                        x-on:click="removeAccount(index)"
                                        class="btn btn-ghost btn-sm btn-square text-slate-400 hover:bg-rose-50 hover:text-rose-600 transition-colors"
                                        aria-label="Hapus platform"
                                        title="Hapus platform"
                                    >
                                        <x-icon name="o-trash" class="h-4 w-4" />
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </section>

                {{-- Section 3: Accordion Manual Fallback Override --}}
                <section x-data="{ fallbackOpen: false }" class="border-t border-slate-100 pt-4">
                    <button
                        type="button"
                        class="flex items-center gap-2 text-sm font-semibold text-slate-600 transition-colors hover:text-primary"
                        x-on:click="fallbackOpen = !fallbackOpen"
                        x-bind:aria-expanded="fallbackOpen"
                    >
                        <x-icon name="o-chevron-down" class="h-4 w-4 transition-transform duration-150" x-bind:class="fallbackOpen ? 'rotate-180 text-primary' : ''" />
                        <span>Tambahkan metrik manual <span class="font-normal text-slate-400">(opsional jika belum di-scrape)</span></span>
                    </button>

                    <div x-show="fallbackOpen" x-cloak class="mt-3 grid grid-cols-1 gap-3 rounded-xl border border-slate-200/90 bg-slate-50/50 p-3.5 sm:grid-cols-2">
                        <div>
                            <label for="create-kol-followers" class="mb-1 block text-sm font-semibold text-slate-700">Manual Followers</label>
                            <input id="create-kol-followers" type="number" wire:model="manual_followers" placeholder="mis. 125000" class="input input-bordered input-sm w-full font-mono text-sm rounded-lg" />
                        </div>

                        <div>
                            <label for="create-kol-avg-views" class="mb-1 block text-sm font-semibold text-slate-700">Manual Rata-rata Views</label>
                            <input id="create-kol-avg-views" type="number" wire:model="manual_avg_views" placeholder="mis. 45000" class="input input-bordered input-sm w-full font-mono text-sm rounded-lg" />
                        </div>

                        <p class="text-xs leading-relaxed text-slate-500 sm:col-span-2">
                            Diterapkan ke akun platform pertama sebagai estimasi awal. Kosongkan saat mengedit untuk mempertahankan data hasil scrape.
                        </p>
                    </div>
                </section>
            </div>

            {{-- Sticky Footer --}}
            <div class="flex flex-col-reverse gap-2 border-t border-slate-200/80 bg-slate-50/75 px-6 py-3.5 sm:flex-row sm:justify-end shrink-0">
                <button type="button" wire:click="$set('showCreateModal', false)" class="btn btn-ghost btn-sm text-sm font-semibold text-slate-600">
                    Batal
                </button>
                <button type="submit" class="btn btn-primary btn-sm text-sm font-bold gap-1.5 active:scale-[0.97] transition-transform duration-150 ease-out">
                    <x-icon name="o-check" class="h-4 w-4" wire:loading.remove wire:target="saveKol" />
                    <span wire:loading wire:target="saveKol" class="loading loading-spinner loading-xs"></span>
                    Simpan KOL
                </button>
            </div>
        </form>
    </x-modal>

    {{-- CONFIRM: REMOVE PLATFORM ACCOUNTS WHILE EDITING --}}
    <x-modal wire:model="showRemovePlatformsModal" title="Hapus akun platform?" subtitle="Akun yang dihapus juga menghilangkan riwayat kontennya." class="backdrop-blur" box-class="max-w-lg">
        <div class="space-y-4">
            <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-3.5">
                <x-icon name="o-exclamation-triangle" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />
                <div class="text-sm leading-5 text-amber-900">
                    <p class="font-semibold">Platform berikut akan dihapus dari profil ini:</p>
                    <p class="mt-1 font-mono font-bold">{{ implode(', ', $pendingRemovedPlatforms) }}</p>
                    <p class="mt-1.5 text-amber-800">10 sampel video terakhir untuk platform tersebut ikut terhapus.</p>
                </div>
            </div>
            <p class="text-sm text-slate-500">Metrik followers, views, dan CPM agregat akan dihitung ulang setelah penyimpanan.</p>
        </div>
        <x-slot:actions>
            <x-button label="Batal" wire:click="cancelRemovePlatforms" class="btn-ghost btn-sm text-sm" />
            <x-button label="Hapus & simpan" icon="o-trash" wire:click="confirmRemovePlatforms" class="btn-error btn-sm text-sm font-semibold" spinner="confirmRemovePlatforms" />
        </x-slot:actions>
    </x-modal>

    {{-- DRAWER / MODAL: DETAIL KOL & HASIL SCRAPER --}}
    @if($activeKol && $showDetailDrawer)
        @php
            $activeSocial = $activeKol->socials->first();
        @endphp
        <x-modal wire:model="showDetailDrawer" title="Detail KOL" subtitle="Profil, evaluasi performa, dan bukti konten" class="backdrop-blur" box-class="max-w-4xl">
            <div class="space-y-6">

                {{-- PROFILE HEADER --}}
                <div class="flex items-start justify-between gap-4 border-b border-slate-200 pb-5">
                    <div class="min-w-0 flex-1">
                        <h3 class="break-words text-lg font-extrabold tracking-tight text-slate-900">{{ $activeKol->name }}</h3>
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            @forelse($activeKol->socials as $socialAccount)
                                <a
                                    href="{{ $socialAccount->safe_profile_url ?? '#' }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    title="{{ ucfirst($socialAccount->platform) }} · {{ '@' . $socialAccount->username }}"
                                    class="inline-flex max-w-full items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 font-mono text-sm font-semibold text-slate-700 transition-colors hover:border-primary/40 hover:bg-primary/5 hover:text-primary"
                                >
                                    @if($socialAccount->platform === 'instagram')
                                        <svg viewBox="0 0 24 24" aria-hidden="true" class="h-4 w-4 shrink-0 fill-current text-[#E4405F]"><path d="M7.0301.084c-1.2768.0602-2.1487.264-2.911.5634-.7888.3075-1.4575.72-2.1228 1.3877-.6652.6677-1.075 1.3368-1.3802 2.127-.2954.7638-.4956 1.6365-.552 2.914-.0564 1.2775-.0689 1.6882-.0626 4.947.0062 3.2583.0206 3.6671.0825 4.9473.061 1.2765.264 2.1482.5635 2.9107.308.7889.72 1.4573 1.388 2.1228.6679.6655 1.3365 1.0743 2.1285 1.38.7632.295 1.6361.4961 2.9134.552 1.2773.056 1.6884.069 4.9462.0627 3.2578-.0062 3.668-.0207 4.9478-.0814 1.28-.0607 2.147-.2652 2.9098-.5633.7889-.3086 1.4578-.72 2.1228-1.3881.665-.6682 1.0745-1.3378 1.3795-2.1284.2957-.7632.4966-1.636.552-2.9124.056-1.2809.069-1.6898.063-4.948-.0063-3.2583-.021-3.6668-.0817-4.9465-.0607-1.2797-.264-2.1487-.5633-2.9117-.3084-.7889-.72-1.4568-1.3876-2.1228C21.2982 1.33 20.628.9208 19.8378.6165 19.074.321 18.2017.1197 16.9244.0645 15.6471.0093 15.236-.005 11.977.0014 8.718.0076 8.31.0215 7.0301.0839m.1402 21.6932c-1.17-.0509-1.8053-.245-2.2287-.408-.5606-.216-.96-.4771-1.3819-.895-.422-.4178-.6811-.8186-.9-1.378-.1644-.4234-.3624-1.058-.4171-2.228-.0595-1.2645-.072-1.6442-.079-4.848-.007-3.2037.0053-3.583.0607-4.848.05-1.169.2456-1.805.408-2.2282.216-.5613.4762-.96.895-1.3816.4188-.4217.8184-.6814 1.3783-.9003.423-.1651 1.0575-.3617 2.227-.4171 1.2655-.06 1.6447-.072 4.848-.079 3.2033-.007 3.5835.005 4.8495.0608 1.169.0508 1.8053.2445 2.228.408.5608.216.96.4754 1.3816.895.4217.4194.6816.8176.9005 1.3787.1653.4217.3617 1.056.4169 2.2263.0602 1.2655.0739 1.645.0796 4.848.0058 3.203-.0055 3.5834-.061 4.848-.051 1.17-.245 1.8055-.408 2.2294-.216.5604-.4763.96-.8954 1.3814-.419.4215-.8181.6811-1.3783.9-.4224.1649-1.0577.3617-2.2262.4174-1.2656.0595-1.6448.072-4.8493.079-3.2045.007-3.5825-.006-4.848-.0608M16.953 5.5864A1.44 1.44 0 1 0 18.39 4.144a1.44 1.44 0 0 0-1.437 1.4424M5.8385 12.012c.0067 3.4032 2.7706 6.1557 6.173 6.1493 3.4026-.0065 6.157-2.7701 6.1506-6.1733-.0065-3.4032-2.771-6.1565-6.174-6.1498-3.403.0067-6.156 2.771-6.1496 6.1738M8 12.0077a4 4 0 1 1 4.008 3.9921A3.9996 3.9996 0 0 1 8 12.0077" /></svg>
                                    @elseif($socialAccount->platform === 'youtube')
                                        <svg viewBox="0 0 24 24" aria-hidden="true" class="h-4 w-4 shrink-0 fill-current text-[#FF0000]"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z" /></svg>
                                    @else
                                        <svg viewBox="0 0 24 24" aria-hidden="true" class="h-4 w-4 shrink-0 fill-current text-slate-950"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z" /></svg>
                                    @endif
                                    <span class="truncate">{{ '@' . $socialAccount->username }}</span>
                                </a>
                            @empty
                                <span class="text-sm text-slate-400">Belum ada akun sosial terhubung</span>
                            @endforelse
                        </div>
                        @if($activeKol->phone)
                            <div class="mt-2 font-mono text-sm text-slate-500">{{ $activeKol->phone }}</div>
                        @endif
                    </div>

                    <button
                        type="button"
                        wire:click="syncScrape('{{ $activeKol->id }}')"
                        wire:loading.attr="disabled"
                        wire:target="syncScrape"
                        title="Scrape ulang semua profil sosial"
                        aria-label="Scrape ulang semua profil sosial"
                        class="btn btn-outline btn-square btn-sm shrink-0"
                    >
                        <x-icon name="o-arrow-path" class="h-4 w-4" wire:loading.class="animate-spin" wire:target="syncScrape" />
                    </button>
                </div>

                {{-- DECISION STRIP --}}
                <div class="grid gap-4 rounded-2xl border border-slate-200 bg-slate-50 p-4 sm:grid-cols-[1.25fr_0.75fr] sm:p-5">
                    <div>
                        <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-[0.16em] text-slate-400">
                            <x-icon name="o-shield-check" class="h-4 w-4 text-primary" />
                            Evaluasi kelayakan KOL
                        </div>
                        <div class="mt-3 flex flex-wrap items-center gap-3">
                            @if($activeKol->cpm_status === 'worth_it')
                                <span class="rounded-lg bg-emerald-600 px-3 py-1.5 text-sm font-extrabold text-white">Worth It!</span>
                                <span class="text-sm font-semibold text-emerald-800">Prioritas rekrutmen utama</span>
                            @elseif($activeKol->cpm_status === 'bagus')
                                <span class="rounded-lg bg-teal-600 px-3 py-1.5 text-sm font-extrabold text-white">Bagus</span>
                                <span class="text-sm font-semibold text-teal-800">Sangat direkomendasikan</span>
                            @elseif($activeKol->cpm_status === 'ok')
                                <span class="rounded-lg bg-blue-600 px-3 py-1.5 text-sm font-extrabold text-white">OK</span>
                                <span class="text-sm font-semibold text-blue-800">Sesuai standar pasar</span>
                            @elseif($activeKol->cpm_status === 'perlu_diperbaiki')
                                <span class="rounded-lg bg-amber-500 px-3 py-1.5 text-sm font-extrabold text-amber-950">Perlu Negosiasi</span>
                                <span class="text-sm font-semibold text-amber-800">Tinjau kembali rate card</span>
                            @elseif($activeKol->cpm_status === 'gagal')
                                <span class="rounded-lg bg-rose-600 px-3 py-1.5 text-sm font-extrabold text-white">Overpriced</span>
                                <span class="text-sm font-semibold text-rose-800">Tidak masuk ambang biaya</span>
                            @else
                                <span class="rounded-lg bg-white px-3 py-1.5 text-sm font-bold text-slate-500 ring-1 ring-slate-200">Belum cukup data</span>
                                <span class="text-sm text-slate-500">Lengkapi data untuk mengevaluasi</span>
                            @endif
                        </div>
                    </div>
                    <div class="border-t border-slate-200 pt-4 sm:border-l sm:border-t-0 sm:pl-5 sm:pt-0">
                        <span class="text-xs font-bold uppercase tracking-[0.16em] text-slate-400">CPM calculated</span>
                        <p class="mt-1 font-mono text-2xl font-extrabold tracking-tight text-slate-900">Rp{{ number_format($activeKol->cpm_calculated ?? 0, 0, ',', '.') }}</p>
                        <span class="text-sm text-slate-500">per 1.000 views</span>
                    </div>
                </div>

                {{-- PERFORMANCE SNAPSHOT --}}
                <div>
                    <div class="mb-3 flex items-end justify-between gap-3">
                        <div>
                            <h4 class="text-sm font-extrabold tracking-tight text-slate-900">Performance snapshot</h4>
                            <p class="mt-0.5 text-sm text-slate-500">Angka utama untuk membandingkan nilai kreator.</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 divide-x divide-y divide-slate-200 overflow-hidden rounded-2xl border border-slate-200 bg-white sm:grid-cols-4 sm:divide-y-0">
                        <div class="p-4">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Followers</span>
                            <p class="mt-1 font-mono text-lg font-extrabold text-slate-900">{{ number_format($activeKol->follower_count ?? 0) }}</p>
                            <span class="font-mono text-xs uppercase text-slate-500">{{ str_replace('_', ' ', $activeKol->tier ?? 'Nano') }}</span>
                        </div>
                        <div class="p-4">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Rate card</span>
                            <p class="mt-1 font-mono text-lg font-extrabold text-slate-900">Rp{{ number_format($activeKol->rate_card ?? 0, 0, ',', '.') }}</p>
                            <span class="text-xs text-slate-500">Tarif kesepakatan</span>
                        </div>
                        <div class="p-4">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Avg. views</span>
                            <p class="mt-1 font-mono text-lg font-extrabold text-slate-900">{{ number_format($activeSocial?->avg_views ?? 0) }}</p>
                            <span class="font-mono text-xs text-slate-500">Median {{ number_format($activeSocial?->median_views ?? 0) }}</span>
                        </div>
                        <div class="p-4">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Data status</span>
                            <p class="mt-1 text-sm font-extrabold text-slate-900">{{ $activeSocial?->last_scraped_at ? 'Tersinkronisasi' : 'Belum sinkron' }}</p>
                            <span class="text-xs text-slate-500">{{ $activeSocial?->last_scraped_at ? $activeSocial->last_scraped_at->diffForHumans() : 'Menunggu scraper' }}</span>
                        </div>
                    </div>
                </div>

                {{-- MULTI-PLATFORM DETAILS --}}
                <div>
                    <div class="mb-3">
                        <h4 class="text-sm font-extrabold tracking-tight text-slate-900">Platform details</h4>
                        <p class="mt-0.5 text-sm text-slate-500">Performa akun dipisahkan per platform agar mudah dibandingkan.</p>
                    </div>

                    @if($activeKol->socials->isNotEmpty())
                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach($activeKol->socials as $socialAccount)
                                @php
                                    $sampleCount = is_array($socialAccount->raw_video_data) ? count($socialAccount->raw_video_data) : 0;
                                @endphp
                                <article class="rounded-2xl border border-slate-200 bg-white p-4">
                                    <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                                        <div class="flex min-w-0 items-center gap-2.5">
                                            @if($socialAccount->platform === 'instagram')
                                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-rose-50 text-[#E4405F]">
                                                    <svg viewBox="0 0 24 24" aria-hidden="true" class="h-5 w-5 fill-current"><path d="M7.0301.084c-1.2768.0602-2.1487.264-2.911.5634-.7888.3075-1.4575.72-2.1228 1.3877-.6652.6677-1.075 1.3368-1.3802 2.127-.2954.7638-.4956 1.6365-.552 2.914-.0564 1.2775-.0689 1.6882-.0626 4.947.0062 3.2583.0206 3.6671.0825 4.9473.061 1.2765.264 2.1482.5635 2.9107.308.7889.72 1.4573 1.388 2.1228.6679.6655 1.3365 1.0743 2.1285 1.38.7632.295 1.6361.4961 2.9134.552 1.2773.056 1.6884.069 4.9462.0627 3.2578-.0062 3.668-.0207 4.9478-.0814 1.28-.0607 2.147-.2652 2.9098-.5633.7889-.3086 1.4578-.72 2.1228-1.3881.665-.6682 1.0745-1.3378 1.3795-2.1284.2957-.7632.4966-1.636.552-2.9124.056-1.2809.069-1.6898.063-4.948-.0063-3.2583-.021-3.6668-.0817-4.9465-.0607-1.2797-.264-2.1487-.5633-2.9117-.3084-.7889-.72-1.4568-1.3876-2.1228C21.2982 1.33 20.628.9208 19.8378.6165 19.074.321 18.2017.1197 16.9244.0645 15.6471.0093 15.236-.005 11.977.0014 8.718.0076 8.31.0215 7.0301.0839m.1402 21.6932c-1.17-.0509-1.8053-.245-2.2287-.408-.5606-.216-.96-.4771-1.3819-.895-.422-.4178-.6811-.8186-.9-1.378-.1644-.4234-.3624-1.058-.4171-2.228-.0595-1.2645-.072-1.6442-.079-4.848-.007-3.2037.0053-3.583.0607-4.848.05-1.169.2456-1.805.408-2.2282.216-.5613.4762-.96.895-1.3816.4188-.4217.8184-.6814 1.3783-.9003.423-.1651 1.0575-.3617 2.227-.4171 1.2655-.06 1.6447-.072 4.848-.079 3.2033-.007 3.5835.005 4.8495.0608 1.169.0508 1.8053.2445 2.228.408.5608.216.96.4754 1.3816.895.4217.4194.6816.8176.9005 1.3787.1653.4217.3617 1.056.4169 2.2263.0602 1.2655.0739 1.645.0796 4.848.0058 3.203-.0055 3.5834-.061 4.848-.051 1.17-.245 1.8055-.408 2.2294-.216.5604-.4763.96-.8954 1.3814-.419.4215-.8181.6811-1.3783.9-.4224.1649-1.0577.3617-2.2262.4174-1.2656.0595-1.6448.072-4.8493.079-3.2045.007-3.5825-.006-4.848-.0608M16.953 5.5864A1.44 1.44 0 1 0 18.39 4.144a1.44 1.44 0 0 0-1.437 1.4424M5.8385 12.012c.0067 3.4032 2.7706 6.1557 6.173 6.1493 3.4026-.0065 6.157-2.7701 6.1506-6.1733-.0065-3.4032-2.771-6.1565-6.174-6.1498-3.403.0067-6.156 2.771-6.1496 6.1738M8 12.0077a4 4 0 1 1 4.008 3.9921A3.9996 3.9996 0 0 1 8 12.0077" /></svg>
                                                </span>
                                            @elseif($socialAccount->platform === 'youtube')
                                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600">
                                                    <svg viewBox="0 0 24 24" aria-hidden="true" class="h-5 w-5 fill-current"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z" /></svg>
                                                </span>
                                            @else
                                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-900">
                                                    <svg viewBox="0 0 24 24" aria-hidden="true" class="h-5 w-5 fill-current"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z" /></svg>
                                                </span>
                                            @endif
                                            <div class="min-w-0">
                                                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ $socialAccount->platform }}</p>
                                                <a href="{{ $socialAccount->safe_profile_url ?? '#' }}" target="_blank" rel="noopener noreferrer" class="block truncate font-mono text-sm font-bold text-primary hover:underline">
                                                    {{ '@' . $socialAccount->username }} ↗
                                                </a>
                                            </div>
                                        </div>
                                        <span class="shrink-0 rounded-md bg-slate-100 px-2 py-1 text-xs font-semibold text-slate-500">
                                            {{ $socialAccount->last_scraped_at ? 'Synced' : 'Pending' }}
                                        </span>
                                    </div>

                                    <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-3">
                                        <div>
                                            <dt class="text-xs font-bold uppercase tracking-wider text-slate-400">Followers</dt>
                                            <dd class="mt-0.5 font-mono text-sm font-extrabold text-slate-900">{{ number_format($activeKol->follower_count ?? 0) }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs font-bold uppercase tracking-wider text-slate-400">Sampled posts</dt>
                                            <dd class="mt-0.5 font-mono text-sm font-extrabold text-slate-900">{{ $sampleCount ?: '—' }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs font-bold uppercase tracking-wider text-slate-400">Average views</dt>
                                            <dd class="mt-0.5 font-mono text-sm font-extrabold text-slate-900">{{ $socialAccount->avg_views ? number_format($socialAccount->avg_views) : '—' }}</dd>
                                        </div>
                                        <div>
                                            <dt class="text-xs font-bold uppercase tracking-wider text-slate-400">Median views</dt>
                                            <dd class="mt-0.5 font-mono text-sm font-extrabold text-slate-900">{{ $socialAccount->median_views ? number_format($socialAccount->median_views) : '—' }}</dd>
                                        </div>
                                    </dl>

                                    <p class="mt-3 border-t border-slate-100 pt-2.5 text-xs text-slate-400">
                                        {{ $socialAccount->last_scraped_at ? 'Diperbarui ' . $socialAccount->last_scraped_at->diffForHumans() : 'Belum ada waktu sinkronisasi' }}
                                    </p>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
                            Belum ada platform sosial yang terhubung.
                        </div>
                    @endif
                </div>

            </div>

            <x-slot:actions>
                <x-button label="Tutup" wire:click="$set('showDetailDrawer', false)" class="btn-ghost btn-sm text-sm" />
            </x-slot:actions>
        </x-modal>
    @endif

    {{-- MODAL: CATATAN TIM PIC --}}
    @if($activeKol && $showNotesModal)
        <x-modal wire:model="showNotesModal" title="Catatan Internal: {{ $activeKol->name }}" subtitle="Log koordinasi specialist & evaluasi kualitatif" class="backdrop-blur">
            <div class="space-y-4">
                
                {{-- LIST NOTES --}}
                <div class="max-h-60 overflow-y-auto space-y-2.5 pr-1">
                    @forelse($activeKol->notes as $note)
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/70 text-sm">
                            <div class="flex items-center justify-between text-xs text-slate-400 mb-1">
                                <span class="font-bold text-slate-700">{{ $note->user?->name ?? 'Tim Internal' }}</span>
                                <span class="font-mono">{{ $note->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="text-slate-800">{{ $note->note }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400 text-center py-4 italic">Belum ada catatan internal untuk KOL ini.</p>
                    @endforelse
                </div>

                {{-- INPUT NEW NOTE --}}
                <div class="pt-2 border-t border-slate-100 flex gap-2">
                    <input
                        type="text"
                        wire:model="newNote"
                        wire:keydown.enter="addNote"
                        placeholder="Tulis catatan kualitatif baru..."
                        class="input input-bordered input-sm flex-1 text-sm" />
                    <x-button label="Kirim" icon="o-paper-airplane" wire:click="addNote" class="btn-primary btn-sm text-sm font-semibold" />
                </div>

            </div>
            <x-slot:actions>
                <x-button label="Selesai" wire:click="$set('showNotesModal', false)" class="btn-ghost btn-sm text-sm" />
            </x-slot:actions>
        </x-modal>
    @endif

    {{-- MODAL ASSIGN TO CAMPAIGN --}}
    <x-modal wire:model="showAssignCampaignModal" title="Tugaskan ke Kampanye" class="backdrop-blur-sm">
        <form wire:submit.prevent="assignToCampaign" class="space-y-4">
            <p class="text-sm text-slate-500">
                Pilih kampanye aktif dan tentukan kesepakatan rate awal untuk kreator <span class="font-bold text-slate-800">{{ $assignKolName }}</span>.
            </p>

            @if($availableCampaigns->isEmpty())
                <div class="rounded-xl border border-slate-200/80 bg-slate-50/75 p-6 text-center space-y-1.5 my-2">
                    <x-icon name="o-information-circle" class="mx-auto h-7 w-7 text-slate-400" />
                    <div class="text-sm font-bold text-slate-800">Semua Kampanye Sudah Terdaftar</div>
                    <p class="text-xs text-slate-500 max-w-xs mx-auto">
                        Kreator <span class="font-bold text-slate-700">{{ $assignKolName }}</span> sudah terdaftar di seluruh kampanye aktif di Deal Pipeline.
                    </p>
                </div>
            @else
                <div class="space-y-3">
                    <div>
                        <label class="mb-1 block text-sm font-semibold text-slate-700">Pilih Kampanye <span class="text-primary">*</span></label>
                        <select wire:model.live="assignCampaignId" class="select select-bordered select-sm w-full text-sm font-semibold text-slate-800" required>
                            <option value="">-- Pilih Kampanye Aktif --</option>
                            @foreach($availableCampaigns as $camp)
                                <option value="{{ $camp->id }}">
                                    {{ $camp->name }} ({{ ucfirst($camp->status) }})@if($camp->fit_score !== null) · Skor {{ number_format($camp->fit_score, 1) }}@endif · Sisa Rp {{ number_format($camp->remaining_budget ?? 0, 0, ',', '.') }}
                                </option>
                            @endforeach
                        </select>
                        @php
                            $selectedAssignCamp = $assignCampaignId ? $availableCampaigns->firstWhere('id', $assignCampaignId) : null;
                        @endphp
                        @if($selectedAssignCamp)
                            <div class="mt-2 flex flex-wrap items-center gap-2 rounded-lg border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs">
                                @if($selectedAssignCamp->fit_score !== null)
                                    <span class="font-mono font-bold text-primary">Kecocokan SPK: {{ number_format($selectedAssignCamp->fit_score, 1) }}/100</span>
                                    <span class="text-slate-300">&middot;</span>
                                @endif
                                <span class="font-mono {{ ($selectedAssignCamp->remaining_budget ?? 0) < 0 ? 'text-rose-600 font-bold' : 'text-slate-600' }}">
                                    Sisa Budget: Rp {{ number_format($selectedAssignCamp->remaining_budget ?? 0, 0, ',', '.') }}
                                </span>
                            </div>
                        @endif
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

    {{-- MODAL KONFIRMASI HAPUS KOL --}}
    <x-modal wire:model="showDeleteModal" class="backdrop-blur-sm" box-class="max-w-sm rounded-2xl border border-slate-200/80 shadow-2xl overflow-hidden p-0">
        <div class="p-6 text-center bg-white space-y-4">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-50 border border-rose-100 text-rose-600">
                <x-icon name="o-trash" class="h-6 w-6" />
            </div>
            <div>
                <h3 class="text-base font-bold text-slate-900">Hapus KOL?</h3>
                <p class="text-sm text-slate-500 mt-1.5 leading-relaxed">
                    Apakah Anda yakin ingin menghapus data kreator <strong class="text-slate-800">{{ $deletingKolName }}</strong> dari database? Tindakan ini tidak dapat dibatalkan.
                </p>
            </div>
            <div class="flex items-center justify-center gap-2.5 pt-2">
                <button
                    type="button"
                    wire:click="$set('showDeleteModal', false)"
                    class="btn btn-ghost btn-sm text-sm font-semibold"
                >
                    Batal
                </button>
                <button
                    type="button"
                    wire:click="deleteKol"
                    class="btn btn-error btn-sm text-sm text-white font-bold active:scale-[0.98] transition-transform duration-100 ease-out"
                >
                    Ya, Hapus
                </button>
            </div>
        </div>
    </x-modal>
</div>
