<div class="space-y-6">
    {{-- HEADER & ACTIONS --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 text-xs font-mono tracking-wider text-slate-400 uppercase">
                <span>Campaign Operations / Awareness</span>
                <span>&middot;</span>
                <span class="font-bold text-slate-600">{{ $totalCampaigns }} Inisiatif</span>
            </div>
            <h1 class="text-2xl font-black tracking-tight text-slate-900 mt-1">
                Manajemen Campaign
            </h1>
            <p class="text-sm sm:text-sm text-slate-500 mt-0.5">
                Kelola kampanye brand awareness, alokasi anggaran IDR, serta monitoring penugasan KOL dan produk.
            </p>
        </div>

        <div class="flex items-center gap-2.5 self-start sm:self-auto">
            <x-button label="Tambah Campaign" icon="o-plus" class="btn-primary btn-sm font-semibold shadow-xs" wire:click="openCreateModal" />
        </div>
    </div>

    {{-- KPI METRICS CARDS --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <x-stat-card label="Total Campaign" :value="number_format($totalCampaigns)" sub="Inisiatif awareness" />
        <x-stat-card label="Campaign Aktif" :value="number_format($activeCampaigns)" sub="Sedang berjalan" />
        <x-stat-card label="Total Anggaran" :value="'Rp ' . number_format($totalBudget, 0, ',', '.')" sub="Plafon anggaran IDR" />
        <x-stat-card label="Alokasi Terpakai" :value="'Rp ' . number_format($totalAllocated, 0, ',', '.')" sub="Deal rate terikat" />
    </div>

    {{-- FILTER BAR --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
        <div class="flex flex-col sm:flex-row items-center gap-3">
            <div class="relative w-full sm:flex-1">
                <x-icon name="o-magnifying-glass" class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama campaign atau objective target..."
                    class="input input-bordered input-sm w-full pl-9 text-sm"
                />
            </div>

            <div class="flex items-center gap-2 w-full sm:w-auto">
                <select wire:model.live="statusFilter" class="select select-bordered select-sm text-sm">
                    <option value="all">Semua Status</option>
                    <option value="draft">Draft</option>
                    <option value="active">Aktif</option>
                    <option value="completed">Selesai</option>
                    <option value="archived">Diarsipkan</option>
                </select>
            </div>
        </div>
    </div>

    {{-- TABLE --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white shadow-2xs overflow-visible">
        <div class="overflow-x-auto lg:overflow-visible">
            <table class="table table-sm w-full">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/75 text-xs font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3 pl-4 pr-2.5 text-left rounded-tl-2xl">Campaign</th>
                        <th class="py-3 px-2.5 text-center">Periode</th>
                        <th class="py-3 px-2.5 text-left">Produk</th>
                        <th class="py-3 px-2.5 text-center">Target</th>
                        <th class="py-3 px-2.5 text-right">Anggaran</th>
                        <th class="py-3 px-2.5 text-center">KOL</th>
                        <th class="py-3 px-2.5 text-center">Status</th>
                        <th class="py-3 pl-2.5 pr-4 text-right rounded-tr-2xl">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm text-slate-600">
                    @forelse($campaigns as $camp)
                        @php
                            $allocated = (float)($camp->allocated_budget ?? 0);
                            $budget = (float)$camp->budget;
                            $remaining = $budget - $allocated;
                            $isOverbudget = $remaining < 0;
                        @endphp
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            {{-- Col 1: Name & Objective (Left) --}}
                            <td class="py-3 pl-4 pr-2.5 text-left max-w-[200px] xl:max-w-[250px]">
                                <a
                                    href="{{ route('campaigns.show', $camp->id) }}"
                                    class="font-bold text-slate-900 hover:text-primary hover:underline truncate block"
                                    title="{{ $camp->name }}"
                                >
                                    {{ $camp->name }}
                                </a>
                                @if($camp->objective)
                                    <div class="text-xs text-slate-400 truncate" title="{{ $camp->objective }}">
                                        {{ $camp->objective }}
                                    </div>
                                @endif
                            </td>

                            {{-- Col 2: Periode (Compact 2-line) --}}
                            <td class="py-3 px-2.5 text-center font-mono text-xs text-slate-700 whitespace-nowrap">
                                @if($camp->start_date && $camp->end_date)
                                    <div>{{ $camp->start_date->format('d M y') }}</div>
                                    <div class="text-xs text-slate-400">&rarr; {{ $camp->end_date->format('d M y') }}</div>
                                @elseif($camp->start_date)
                                    <div>Mulai {{ $camp->start_date->format('d M y') }}</div>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>

                            {{-- Col 3: Produk Terkait --}}
                            <td class="py-3 px-2.5 text-left max-w-[130px]">
                                @if($camp->products->isNotEmpty())
                                    <div class="text-xs font-medium text-slate-700 truncate" title="{{ $camp->products->pluck('name')->implode(', ') }}">
                                        {{ $camp->products->take(2)->pluck('name')->implode(', ') }}
                                    </div>
                                    @if($camp->products->count() > 2)
                                        <div class="text-xs font-mono text-slate-400" title="{{ $camp->products->pluck('name')->implode(', ') }}">
                                            +{{ $camp->products->count() - 2 }} produk
                                        </div>
                                    @endif
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>

                            {{-- Col 4: Target KPI --}}
                            <td class="py-3 px-2.5 text-center whitespace-nowrap">
                                <div class="text-xs font-mono text-slate-800">
                                    {{ $camp->target_views ? number_format($camp->target_views, 0, ',', '.') : '—' }} <span class="text-xs text-slate-400">v</span>
                                </div>
                                <div class="text-xs font-mono text-slate-500">
                                    ER {{ $camp->target_er !== null ? number_format($camp->target_er, 1) . '%' : '—' }}
                                </div>
                            </td>

                            {{-- Col 5: Anggaran --}}
                            <td class="py-3 px-2.5 text-right font-mono whitespace-nowrap">
                                <div class="font-bold text-slate-900 text-xs">
                                    Rp {{ number_format($budget, 0, ',', '.') }}
                                </div>
                                <div class="text-xs {{ $isOverbudget ? 'text-rose-600 font-bold' : 'text-slate-500' }}">
                                    Sisa: Rp {{ number_format($remaining, 0, ',', '.') }}
                                    @if($isOverbudget)
                                        <span title="Overbudget" class="text-rose-500 font-extrabold">!</span>
                                    @endif
                                </div>
                            </td>

                            {{-- Col 6: KOL Ditugaskan --}}
                            <td class="py-3 px-2.5 text-center whitespace-nowrap">
                                <span class="font-mono text-sm {{ $camp->kols_count > 0 ? 'text-primary font-bold' : 'text-slate-400' }}">
                                    {{ $camp->kols_count }} KOL
                                </span>
                            </td>

                            {{-- Col 7: Status --}}
                            <td class="py-3 px-2.5 text-center whitespace-nowrap">
                                @if($camp->isLocked())
                                    <span
                                        class="inline-flex items-center justify-center w-24 h-7 rounded-lg border border-blue-300 bg-blue-50 text-blue-800 text-xs font-semibold cursor-not-allowed"
                                        title="Campaign Selesai terkunci"
                                    >
                                        Selesai
                                    </span>
                                @else
                                    <select
                                        wire:change="updateStatus('{{ $camp->id }}', $event.target.value)"
                                        class="select select-bordered select-xs font-semibold rounded-lg text-xs py-0 h-7 w-24 transition-colors focus:outline-none focus:border-primary cursor-pointer
                                            {{ $camp->status === 'active' ? 'bg-emerald-50 text-emerald-800 border-emerald-300' :
                                               ($camp->status === 'archived' ? 'bg-amber-50 text-amber-800 border-amber-300' :
                                               'bg-slate-100 text-slate-700 border-slate-300') }}"
                                        title="Klik untuk mengubah status kampanye"
                                    >
                                        <option value="draft" {{ $camp->status === 'draft' ? 'selected' : '' }}>Draft</option>
                                        <option value="active" {{ $camp->status === 'active' ? 'selected' : '' }}>Aktif</option>
                                        <option value="completed" {{ $camp->status === 'completed' ? 'selected' : '' }}>Selesai</option>
                                        <option value="archived" {{ $camp->status === 'archived' ? 'selected' : '' }}>Arsip</option>
                                    </select>
                                @endif
                            </td>

                            {{-- Col 8: Aksi (Right) --}}
                            <td class="py-3 pl-2.5 pr-4 text-right whitespace-nowrap">
                                <div class="dropdown dropdown-end {{ ($loop->count > 3 && $loop->iteration > ($loop->count - 3)) ? 'dropdown-top' : '' }}">
                                    <button
                                        tabindex="0"
                                        type="button"
                                        class="btn btn-ghost btn-square btn-xs text-slate-500 hover:text-slate-800 hover:bg-slate-100"
                                        title="Menu Aksi"
                                        aria-label="Aksi untuk {{ $camp->name }}"
                                    >
                                        <x-icon name="o-ellipsis-vertical" class="w-4 h-4" />
                                    </button>
                                    <ul
                                        tabindex="0"
                                        class="dropdown-content z-50 menu p-1.5 shadow-xl bg-white rounded-xl border border-slate-200/80 w-52 text-sm font-medium space-y-0.5"
                                    >
                                        @if(! $camp->isLocked())
                                            <li>
                                                <button
                                                    type="button"
                                                    wire:click="openEditModal('{{ $camp->id }}')"
                                                    class="hover:text-primary text-slate-700"
                                                >
                                                    <x-icon name="o-pencil-square" class="w-3.5 h-3.5 text-slate-500" />
                                                    Edit Campaign
                                                </button>
                                            </li>
                                            <li>
                                                <a
                                                    href="{{ route('campaigns.pipeline', ['campaignId' => $camp->id, 'openRecommendation' => 1]) }}"
                                                    class="hover:text-primary text-slate-700"
                                                >
                                                    <x-icon name="o-sparkles" class="w-3.5 h-3.5 text-amber-500" />
                                                    Rekomendasi KOL
                                                </a>
                                            </li>
                                        @else
                                            <li class="px-2 py-1 text-xs font-mono text-slate-400">
                                                Terkunci (Campaign Selesai)
                                            </li>
                                            @if(auth()->user()?->role === 'admin')
                                                <li>
                                                    <button
                                                        type="button"
                                                        wire:click="reopenCampaign('{{ $camp->id }}')"
                                                        class="hover:text-primary text-slate-700"
                                                    >
                                                        <x-icon name="o-lock-open" class="w-3.5 h-3.5 text-amber-600" />
                                                        Buka Kunci (Reopen)
                                                    </button>
                                                </li>
                                            @endif
                                        @endif
                                        <li>
                                            <a
                                                href="{{ route('campaigns.show', $camp->id) }}"
                                                class="hover:text-primary text-slate-700"
                                            >
                                                <x-icon name="o-eye" class="w-3.5 h-3.5 text-slate-500" />
                                                Detail Campaign
                                            </a>
                                        </li>
                                        <li>
                                            <a
                                                href="{{ route('campaigns.pipeline', ['campaignId' => $camp->id]) }}"
                                                class="hover:text-primary text-slate-700"
                                            >
                                                <x-icon name="o-funnel" class="w-3.5 h-3.5 text-primary" />
                                                Buka Deal Pipeline
                                            </a>
                                        </li>
                                        <li>
                                            <a
                                                href="{{ route('campaigns.broadcast', ['campaignId' => $camp->id]) }}"
                                                class="hover:text-primary text-slate-700"
                                            >
                                                <x-icon name="o-paper-airplane" class="w-3.5 h-3.5 text-emerald-600" />
                                                Kirim SoW Broadcast
                                            </a>
                                        </li>
                                        @if(! $camp->isLocked())
                                            <div class="divider my-1"></div>
                                            <li>
                                                <button
                                                    type="button"
                                                    wire:click="confirmDelete('{{ $camp->id }}')"
                                                    class="hover:bg-rose-50 text-rose-600 hover:text-rose-700"
                                                >
                                                    <x-icon name="o-trash" class="w-3.5 h-3.5" />
                                                    Hapus Campaign
                                                </button>
                                            </li>
                                        @endif
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-slate-400">
                                Tidak ada data campaign yang cocok dengan pencarian atau filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- TABLE FOOTER: PAGINATION & ROWS-PER-PAGE --}}
        <div class="px-5 py-3 border-t border-slate-200/80 bg-slate-50/60 rounded-b-2xl flex flex-col sm:flex-row items-center justify-between gap-3.5 select-none">
            {{-- Left: Item Counts --}}
            <div class="text-sm text-slate-500 font-medium">
                @if($campaigns->total() > 0)
                    Menampilkan <span class="font-bold text-slate-800">{{ $campaigns->firstItem() }}</span>–<span class="font-bold text-slate-800">{{ $campaigns->lastItem() }}</span> dari <span class="font-bold text-slate-800">{{ $campaigns->total() }}</span> campaign
                @else
                    Menampilkan <span class="font-bold text-slate-800">0</span> campaign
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
                        <option value="5">5</option>
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                    </select>
                </div>

                @if($campaigns->hasPages())
                    <div class="h-4 w-px bg-slate-200 hidden sm:block"></div>

                    {{-- Clean Custom Pagination Buttons --}}
                    {{ $campaigns->links('livewire.components.pagination', data: ['scrollTo' => false]) }}
                @endif
            </div>
        </div>
    </div>

    {{-- CREATE / EDIT MODAL (3-PHASE STEPPER MODAL) --}}
    <x-modal wire:model="showModal" wire:ignore.self class="backdrop-blur-md" box-class="max-w-2xl w-full p-0 overflow-hidden rounded-2xl shadow-2xl border border-slate-200/80" separator>
        <div class="flex flex-col bg-white">
            {{-- Header --}}
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-white">
                <div class="flex items-center gap-3">
                    <div class="h-9 w-9 rounded-xl bg-primary/10 border border-primary/20 flex items-center justify-center text-primary">
                        <x-icon name="o-megaphone" class="h-5 w-5" />
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900 tracking-tight">
                            {{ $campaignId ? 'Edit Campaign' : 'Tambah Campaign Baru' }}
                        </h3>
                        <p class="text-xs text-slate-500 font-medium">
                            Tahap {{ $step }} dari 3:
                            @if($step === 1)
                                Informasi Utama, Jadwal & Anggaran
                            @elseif($step === 2)
                                Produk Kampanye Terkait
                            @else
                                Arahan Deliverable Konten (SOW)
                            @endif
                        </p>
                    </div>
                </div>

                {{-- Step Indicator Dots --}}
                <div class="flex items-center gap-1.5 mr-2">
                    <span class="h-2 w-6 rounded-full transition-all {{ $step === 1 ? 'bg-primary' : 'bg-slate-200' }}"></span>
                    <span class="h-2 w-6 rounded-full transition-all {{ $step === 2 ? 'bg-primary' : 'bg-slate-200' }}"></span>
                    <span class="h-2 w-6 rounded-full transition-all {{ $step === 3 ? 'bg-primary' : 'bg-slate-200' }}"></span>
                </div>
            </div>

            {{-- Form Body with Instant Client-Side Reactive Metrics --}}
            <form
                wire:submit="save"
                id="campaign-form"
                class="p-6 text-sm"
                x-data="{
                    rawBudget: @entangle('budget').live,
                    rawViews: @entangle('target_views').live,
                    rawEr: @entangle('target_er').live,

                    formatNumber(val) {
                        if (!val) return '';
                        let num = val.toString().replace(/[^\d]/g, '');
                        return num ? parseInt(num, 10).toLocaleString('id-ID') : '';
                    },

                    get budgetNum() {
                        if (!this.rawBudget) return 0;
                        let n = this.rawBudget.toString().replace(/[^\d]/g, '');
                        return n ? parseFloat(n) : 0;
                    },

                    get viewsNum() {
                        if (!this.rawViews) return 0;
                        let n = this.rawViews.toString().replace(/[^\d]/g, '');
                        return n ? parseInt(n, 10) : 0;
                    },

                    get erNum() {
                        if (!this.rawEr) return 0;
                        let n = this.rawEr.toString().replace(',', '.');
                        return n ? parseFloat(n) : 0;
                    },

                    get cpm() {
                        if (this.budgetNum > 0 && this.viewsNum > 0) {
                            return Math.round((this.budgetNum / this.viewsNum) * 1000).toLocaleString('id-ID');
                        }
                        return null;
                    },

                    get cpv() {
                        if (this.budgetNum > 0 && this.viewsNum > 0) {
                            let val = this.budgetNum / this.viewsNum;
                            return Number.isInteger(val) ? val.toLocaleString('id-ID') : Math.round(val).toLocaleString('id-ID');
                        }
                        return null;
                    },

                    get cpe() {
                        if (this.budgetNum > 0 && this.viewsNum > 0 && this.erNum > 0) {
                            let engagements = this.viewsNum * (this.erNum / 100);
                            if (engagements > 0) {
                                let val = this.budgetNum / engagements;
                                return Number.isInteger(val) ? val.toLocaleString('id-ID') : Math.round(val).toLocaleString('id-ID');
                            }
                        }
                        return null;
                    }
                }"
            >
                {{-- PHASE 1: Informasi Utama, Jadwal, Budget & Target KPI --}}
                @if($step === 1)
                    <div class="space-y-4">
                        {{-- Nama Campaign --}}
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">
                                Nama Campaign <span class="text-rose-500 font-bold">*</span>
                            </label>
                            <input
                                type="text"
                                wire:model="name"
                                placeholder="mis. Brand Ramadan Awareness 2026"
                                class="input input-bordered input-sm w-full text-sm rounded-lg focus:outline-primary transition-shadow"
                            />
                            @error('name') <span class="text-rose-500 text-xs mt-1 block font-medium">{{ $message }}</span> @enderror
                        </div>

                        {{-- Jadwal & Anggaran --}}
                        <div class="space-y-2 pt-2.5 border-t border-slate-100">
                            <div class="flex items-center gap-1.5 text-slate-400 text-xs font-extrabold uppercase tracking-wider">
                                <x-icon name="o-calendar-days" class="h-3.5 w-3.5 text-slate-400" />
                                <span>Jadwal & Anggaran IDR</span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-1">Tanggal Mulai</label>
                                    <input
                                        type="date"
                                        wire:model="start_date"
                                        class="input input-bordered input-sm w-full text-sm rounded-lg font-mono text-slate-700"
                                    />
                                    @error('start_date') <span class="text-rose-500 text-xs mt-1 block font-medium">{{ $message }}</span> @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-1">Tanggal Selesai</label>
                                    <input
                                        type="date"
                                        wire:model="end_date"
                                        class="input input-bordered input-sm w-full text-sm rounded-lg font-mono text-slate-700"
                                    />
                                    @error('end_date') <span class="text-rose-500 text-xs mt-1 block font-medium">{{ $message }}</span> @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-1">
                                        Plafon Anggaran <span class="text-rose-500 font-bold">*</span>
                                    </label>
                                    <div class="relative">
                                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 font-bold text-xs">Rp</span>
                                        <input
                                            type="text"
                                            x-model="rawBudget"
                                            x-on:input="rawBudget = formatNumber($event.target.value)"
                                            placeholder="20.000.000"
                                            class="input input-bordered input-sm w-full pl-9 text-sm font-mono font-bold text-slate-900 rounded-lg"
                                        />
                                    </div>
                                    @error('budget') <span class="text-rose-500 text-xs mt-1 block font-medium">{{ $message }}</span> @enderror
                                </div>
                            </div>
                        </div>

                        {{-- Target KPI & Metrics --}}
                        <div class="space-y-2 pt-2.5 border-t border-slate-100">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-1.5 text-slate-400 text-xs font-extrabold uppercase tracking-wider">
                                    <x-icon name="o-chart-bar" class="h-3.5 w-3.5 text-slate-400" />
                                    <span>Target KPI & Objective</span>
                                </div>

                                {{-- Targeted CPM, CPV & CPE Instant Indicator --}}
                                <template x-if="cpm !== null && cpv !== null">
                                    <span class="text-xs font-mono text-slate-600">
                                        CPM: <strong class="text-slate-900 font-bold" x-text="'Rp ' + cpm"></strong>
                                        <span class="text-slate-300 mx-1">|</span>
                                        CPV: <strong class="text-slate-900 font-bold" x-text="'Rp ' + cpv"></strong>
                                        <template x-if="cpe !== null">
                                            <span>
                                                <span class="text-slate-300 mx-1">|</span>
                                                CPE: <strong class="text-slate-900 font-bold" x-text="'Rp ' + cpe"></strong>
                                            </span>
                                        </template>
                                    </span>
                                </template>
                                <template x-if="cpm === null && budgetNum > 0">
                                    <span class="text-xs text-slate-400 font-medium italic">
                                        *Masukkan target views & ER untuk kalkulasi metrik
                                    </span>
                                </template>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-1">Target Total Views</label>
                                    <div class="relative">
                                        <input
                                            type="text"
                                            x-model="rawViews"
                                            x-on:input="rawViews = formatNumber($event.target.value)"
                                            placeholder="500.000"
                                            class="input input-bordered input-sm w-full pr-14 text-sm font-mono text-slate-800 rounded-lg"
                                        />
                                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-xs font-semibold text-slate-400 uppercase">Views</span>
                                    </div>
                                    @error('target_views') <span class="text-rose-500 text-xs mt-1 block font-medium">{{ $message }}</span> @enderror
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-1">Target Engagement Rate</label>
                                    <div class="relative">
                                        <input
                                            type="number"
                                            step="0.01"
                                            x-model="rawEr"
                                            placeholder="3.50"
                                            class="input input-bordered input-sm w-full pr-8 text-sm font-mono text-slate-800 rounded-lg"
                                        />
                                        <span class="absolute right-3 top-1/2 -translate-y-1/2 text-sm font-bold text-slate-400">%</span>
                                    </div>
                                    @error('target_er') <span class="text-rose-500 text-xs mt-1 block font-medium">{{ $message }}</span> @enderror
                                </div>
                            </div>
                        </div>

                        {{-- Objective & Key Message --}}
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Objective & Key Message</label>
                            <textarea
                                wire:model="objective"
                                rows="3"
                                placeholder="Tujuan kampanye, hashtag utama (#BrandEveryday), dan pesan kunci awareness..."
                                class="textarea textarea-bordered textarea-sm w-full text-sm rounded-lg leading-relaxed focus:outline-primary resize-none"
                            ></textarea>
                            @error('objective') <span class="text-rose-500 text-xs mt-1 block font-medium">{{ $message }}</span> @enderror
                        </div>
                    </div>
                @endif

                {{-- PHASE 2: Produk Kampanye Terkait --}}
                @if($step === 2)
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-1.5 text-slate-400 text-xs font-extrabold uppercase tracking-wider">
                                <x-icon name="o-cube" class="h-3.5 w-3.5 text-slate-400" />
                                <span>Produk Kampanye Terkait</span>
                            </div>
                            <span class="text-xs font-bold text-slate-500 font-mono bg-slate-100 px-2.5 py-0.5 rounded-full">
                                {{ count($selected_product_ids) }} Dipilih
                            </span>
                        </div>

                        {{-- Product Search Input --}}
                        <div class="relative">
                            <x-icon name="o-magnifying-glass" class="absolute left-3 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-slate-400" />
                            <input
                                type="text"
                                wire:model.live.debounce.200ms="productSearch"
                                placeholder="Cari nama produk, SKU, kategori..."
                                class="input input-bordered input-sm w-full pl-9 text-sm rounded-lg bg-slate-50/50 focus:bg-white transition-colors"
                            />
                            @if(!empty($productSearch))
                                <button
                                    type="button"
                                    wire:click="$set('productSearch', '')"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"
                                >
                                    <x-icon name="o-x-mark" class="h-3.5 w-3.5" />
                                </button>
                            @endif
                        </div>

                        {{-- Product List --}}
                        <div class="rounded-xl border border-slate-200/90 bg-slate-50/40 p-2.5 max-h-[310px] overflow-y-auto space-y-2">
                            @forelse($availableProducts as $prod)
                                @php
                                    $isSelected = in_array($prod->id, $selected_product_ids);
                                @endphp
                                <label class="flex items-center gap-3 p-2.5 rounded-xl border transition-all cursor-pointer {{ $isSelected ? 'bg-primary/5 border-primary/40 text-primary shadow-2xs' : 'bg-white border-slate-200/80 hover:border-slate-300 text-slate-700' }}">
                                    <input
                                        type="checkbox"
                                        value="{{ $prod->id }}"
                                        wire:model="selected_product_ids"
                                        class="checkbox checkbox-primary checkbox-sm rounded"
                                    />
                                    <div class="flex-1 min-w-0">
                                        <div class="font-bold text-sm truncate leading-tight {{ $isSelected ? 'text-primary' : 'text-slate-800' }}">
                                            {{ $prod->name }}
                                        </div>
                                        @if($prod->sku)
                                            <div class="text-xs font-mono text-slate-400 mt-0.5">
                                                {{ $prod->sku }}
                                            </div>
                                        @endif
                                    </div>
                                </label>
                            @empty
                                <div class="text-xs text-slate-400 p-6 text-center">
                                    @if(!empty($productSearch))
                                        Tidak ditemukan produk yang cocok dengan "{{ $productSearch }}".
                                    @else
                                        Belum ada data produk aktif.
                                    @endif
                                </div>
                            @endforelse
                        </div>
                        @error('selected_product_ids') <span class="text-rose-500 text-xs mt-1 block font-medium">{{ $message }}</span> @enderror
                    </div>
                @endif

                {{-- PHASE 3: Arahan Deliverable Konten (SOW) --}}
                @if($step === 3)
                    <div class="space-y-3">
                        <div class="flex items-center gap-1.5 text-slate-400 text-xs font-extrabold uppercase tracking-wider">
                            <x-icon name="o-document-text" class="h-3.5 w-3.5 text-slate-400" />
                            <span>Arahan Deliverable (SOW)</span>
                        </div>
                        <textarea
                            wire:model="sow"
                            rows="9"
                            placeholder="Panduan deliverable untuk KOL (misal: 1x Video TikTok Review Gaesa Backpack & Story Re-post)..."
                            class="textarea textarea-bordered textarea-sm w-full text-sm rounded-xl leading-relaxed focus:outline-primary resize-none"
                        ></textarea>
                        @error('sow') <span class="text-rose-500 text-xs mt-1 block font-medium">{{ $message }}</span> @enderror
                    </div>
                @endif
            </form>

            {{-- Stepper Footer Actions --}}
            <div class="px-6 py-3.5 border-t border-slate-100 flex items-center justify-between bg-slate-50/80">
                <div>
                    @if($step > 1)
                        <button
                            type="button"
                            wire:click="previousStep"
                            class="btn btn-ghost btn-sm text-sm font-semibold text-slate-600 hover:bg-slate-200/60 transition-transform active:scale-95"
                        >
                            <x-icon name="o-arrow-left" class="h-3.5 w-3.5" />
                            Kembali
                        </button>
                    @else
                        <button
                            type="button"
                            wire:click="$set('showModal', false)"
                            class="btn btn-ghost btn-sm text-sm font-semibold text-slate-600 hover:bg-slate-200/60 transition-transform active:scale-95"
                        >
                            Batal
                        </button>
                    @endif
                </div>

                <div class="flex items-center gap-2">
                    @if($campaignId && $step < 3)
                        <button
                            type="submit"
                            form="campaign-form"
                            class="btn btn-outline btn-primary btn-sm text-sm font-bold transition-transform active:scale-95"
                        >
                            <x-icon name="o-check" class="h-4 w-4" />
                            Simpan Perubahan
                        </button>
                    @endif

                    @if($step < 3)
                        <button
                            type="button"
                            wire:click="nextStep"
                            class="btn btn-primary btn-sm text-sm font-bold shadow-xs transition-transform active:scale-95"
                        >
                            Lanjut
                            <x-icon name="o-arrow-right" class="h-3.5 w-3.5" />
                        </button>
                    @else
                        <button
                            type="submit"
                            form="campaign-form"
                            class="btn btn-primary btn-sm text-sm font-bold shadow-xs transition-transform active:scale-95"
                        >
                            <x-icon name="o-check" class="h-4 w-4" />
                            {{ $campaignId ? 'Simpan Perubahan' : 'Buat Campaign' }}
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </x-modal>

    {{-- DELETE CONFIRMATION MODAL --}}
    <x-modal wire:model="showDeleteModal" class="backdrop-blur-sm" box-class="max-w-sm rounded-2xl border border-slate-200/80 shadow-2xl overflow-hidden p-0">
        <div class="p-6 text-center bg-white">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-rose-50 text-rose-600 mb-3.5 border border-rose-100">
                <x-icon name="o-exclamation-triangle" class="h-6 w-6" />
            </div>
            <h3 class="text-base font-bold text-slate-900">Hapus Campaign?</h3>
            <p class="text-sm text-slate-500 mt-1">
                Apakah Anda yakin ingin menghapus campaign <strong class="text-slate-800">{{ $deletingCampaignName }}</strong>?
            </p>

            @if($deletingCampaignKolsCount > 0)
                <div class="mt-4 rounded-xl bg-rose-50/70 border border-rose-200/80 p-3 text-xs text-rose-800 text-left space-y-1">
                    <div class="font-bold flex items-center gap-1.5 text-rose-900">
                        <x-icon name="o-no-symbol" class="h-4 w-4 text-rose-600" />
                        <span>Penghapusan Ditolak</span>
                    </div>
                    <p class="leading-relaxed">
                        Campaign ini sudah memiliki <strong>{{ $deletingCampaignKolsCount }} KOL ditugaskan</strong>. Data historis kolaborasi dilindungi. Silakan ubah status menjadi <strong>Diarsipkan</strong> jika sudah selesai.
                    </p>
                </div>
            @endif

            <div class="flex items-center justify-center gap-2 mt-6">
                <button
                    type="button"
                    wire:click="$set('showDeleteModal', false)"
                    class="btn btn-ghost btn-sm text-sm font-semibold text-slate-600 transition-transform active:scale-95"
                >
                    Batal
                </button>
                @if($deletingCampaignKolsCount === 0)
                    <button
                        type="button"
                        wire:click="delete"
                        class="btn btn-error btn-sm text-sm text-white font-bold shadow-xs transition-transform active:scale-95"
                    >
                        Ya, Hapus
                    </button>
                @endif
            </div>
        </div>
    </x-modal>
</div>
