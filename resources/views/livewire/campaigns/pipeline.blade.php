<div class="space-y-6">
    {{-- HEADER & ACTIONS --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 text-xs font-mono tracking-wider text-slate-400 uppercase">
                <span>Campaign Operations / Pipeline</span>
                <span>&middot;</span>
                <span class="font-bold text-slate-600">{{ $totalDeals }} di Pipeline</span>
            </div>
            <h1 class="text-2xl font-black tracking-tight text-slate-900 mt-1">
                Deal Pipeline
            </h1>
            <p class="text-sm sm:text-sm text-slate-500 mt-0.5">
                Visualisasi dan manajemen alur penawaran, negosiasi rate card, hingga persetujuan draft SoW kampanye.
            </p>
        </div>

        <div class="flex items-center gap-2.5 self-start sm:self-auto">
            @if($currentCampaign?->isLocked())
                <span class="font-mono text-sm font-semibold text-slate-500">
                    Terkunci (Campaign Selesai · Read-only)
                </span>
            @elseif($campaignId)
                <button
                    type="button"
                    wire:click="openRecommendationModal"
                    class="btn btn-outline btn-sm gap-1.5 text-sm font-semibold shadow-2xs border-slate-300 hover:border-slate-400 active:scale-[0.98] transition-transform duration-100 ease-out"
                >
                    <x-icon name="o-sparkles" class="h-4 w-4 text-amber-500" wire:loading.remove wire:target="openRecommendationModal" />
                    <span wire:loading wire:target="openRecommendationModal" class="loading loading-spinner loading-xs text-amber-500"></span>
                    Rekomendasi KOL
                </button>
            @endif
            <a
                href="{{ $campaignId ? route('campaigns.broadcast', ['campaignId' => $campaignId]) : route('campaigns.broadcast') }}"
                class="btn btn-primary btn-sm gap-1.5 text-sm font-semibold shadow-xs active:scale-[0.98] transition-transform duration-150 ease-out"
            >
                <x-icon name="o-chat-bubble-left-right" class="h-4 w-4" />
                Kirim SoW Broadcast
            </a>
        </div>
    </div>

    {{-- FILTER & SEARCH TOOLBAR --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white p-3.5 shadow-2xs">
        <div class="flex flex-col sm:flex-row items-center justify-between gap-3">
            {{-- Campaign Selector --}}
            <div class="flex items-center gap-2.5 w-full sm:w-auto">
                <label class="text-sm font-bold text-slate-600 shrink-0">Kampanye:</label>
                <select
                    wire:model.live="campaignId"
                    class="select select-bordered select-sm text-sm font-bold text-slate-800 focus:border-primary focus:ring-1 focus:ring-primary w-full sm:w-72"
                >
                    <option value="">-- Semua Kampanye --</option>
                    @foreach($campaigns as $camp)
                        <option value="{{ $camp->id }}">{{ $camp->name }} ({{ ucfirst($camp->status) }})</option>
                    @endforeach
                </select>
            </div>

            {{-- Search & Rejected Dropdown --}}
            <div class="flex items-center gap-2 w-full sm:w-auto">
                @if($campaignId)
                    <div class="dropdown dropdown-end shrink-0">
                        <button
                            tabindex="0"
                            type="button"
                            class="btn btn-sm btn-outline border-slate-200 gap-1.5 text-sm font-semibold text-slate-600 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200"
                        >
                            <x-icon name="o-archive-box-x-mark" class="h-3.5 w-3.5" />
                            Ditolak ({{ $rejectedDeals->count() }})
                            <x-icon name="o-chevron-down" class="h-3 w-3 opacity-60" />
                        </button>

                        <div
                            tabindex="0"
                            class="dropdown-content z-50 mt-2 w-80 rounded-xl border border-slate-200/90 bg-white p-3 shadow-xl space-y-2.5"
                        >
                            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                                <span class="text-sm font-bold text-slate-800">Deal Ditolak / Dibatalkan</span>
                                <span class="font-mono text-xs text-slate-400">{{ $rejectedDeals->count() }} KOL</span>
                            </div>

                            @if($rejectedDeals->isEmpty())
                                <p class="py-4 text-center text-xs text-slate-400">
                                    Belum ada deal yang ditolak.
                                </p>
                            @else
                                <div class="max-h-64 space-y-1.5 overflow-y-auto pr-0.5">
                                    @foreach($rejectedDeals as $deal)
                                        <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-200/80 bg-slate-50/60 px-2.5 py-2">
                                            <a href="{{ route('kols.show', $deal->kol->id) }}" class="text-sm font-bold text-slate-900 hover:text-primary truncate">
                                                {{ $deal->kol->name }}
                                            </a>
                                            @if(! $deal->campaign?->isLocked())
                                                <button
                                                    type="button"
                                                    wire:click="restoreDeal('{{ $deal->id }}')"
                                                    title="Pulihkan ke Negosiasi"
                                                    class="btn btn-xs bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 px-2 text-xs shrink-0"
                                                >
                                                    <x-icon name="o-arrow-uturn-left" class="h-3 w-3" />
                                                    Pulihkan
                                                </button>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                <div class="relative w-full sm:w-72">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <x-icon name="o-magnifying-glass" class="h-3.5 w-3.5" />
                    </span>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari KOL di pipeline..."
                        class="input input-bordered input-sm pl-9 text-sm w-full text-slate-800"
                    />
                </div>
            </div>
        </div>
    </div>

    {{-- METRIC SUMMARY BAR --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <x-stat-card label="Total di Pipeline" :value="number_format($totalDeals)" sub="KOL terdaftar pada kampanye" />
        <x-stat-card label="Deals Agreed" :value="number_format($dealAgreedCount)" sub="Sepakat rate & siap produksi" />
        <x-stat-card label="Committed Budget" :value="'Rp ' . number_format($committedBudget, 0, ',', '.')" sub="Total rate deal disepakati" />
        <x-stat-card label="Conversion Rate" :value="$conversionRate . '%'" sub="Rasio deal agreed vs outreach" />
    </div>

    @if(!$campaignId)
        <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/50 p-12 text-center">
            <x-icon name="o-megaphone" class="mx-auto h-10 w-10 text-slate-400" />
            <h3 class="mt-2 text-sm font-bold text-slate-800">Pilih Kampanye Terlebih Dahulu</h3>
            <p class="mt-1 text-sm text-slate-500 max-w-sm mx-auto">
                Silakan pilih salah satu kampanye aktif pada dropdown di atas untuk melihat dan mengelola alur deal pipeline KOL.
            </p>
        </div>
    @else
        {{-- KANBAN BOARD COLUMNS --}}
        <div class="flex gap-4 overflow-x-auto pb-6 pt-1 select-none">
            @foreach($pipelineStages as $stageKey => $meta)
                @php
                    $stageDeals = $columns[$stageKey] ?? collect();
                    $nav = \App\Livewire\Campaigns\Pipeline::STAGE_NAVIGATION[$stageKey] ?? ['prev' => null, 'next' => null];
                    $prevStage = $nav['prev'];
                    $nextStage = $nav['next'];
                @endphp

                <div class="flex-shrink-0 w-80 rounded-xl bg-slate-100/70 border border-slate-200/80 flex flex-col max-h-[calc(100vh-280px)] shadow-xs">
                    {{-- Column Header --}}
                    <div class="p-3 border-b border-slate-200/80 rounded-t-xl bg-white">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-bold text-slate-900 tracking-tight">{{ $meta['label'] }}</h3>
                            <span class="font-mono text-sm font-semibold text-slate-500">
                                {{ $stageDeals->count() }}
                            </span>
                        </div>
                        <p class="mt-0.5 text-xs text-slate-400">{{ $meta['desc'] }}</p>
                    </div>

                    {{-- Cards List --}}
                    <div class="p-2 space-y-2.5 overflow-y-auto flex-1">
                        @forelse($stageDeals as $deal)
                            <div class="rounded-lg border border-slate-200 bg-white p-3 shadow-xs hover:border-slate-300 transition-all space-y-2">
                                {{-- Card Header: Name & Tier --}}
                                <div class="flex items-start justify-between gap-1.5">
                                    <div class="min-w-0">
                                        <a href="{{ route('kols.show', $deal->kol->id) }}" class="text-sm font-bold text-slate-900 hover:text-primary transition-colors truncate block">
                                            {{ $deal->kol->name }}
                                        </a>
                                        @if($deal->kol->real_name)
                                            <span class="text-xs text-slate-400 block truncate">{{ $deal->kol->real_name }}</span>
                                        @endif
                                        @if(empty($campaignId) && $deal->campaign)
                                            <span class="mt-0.5 inline-flex items-center rounded bg-slate-100 px-1.5 py-0.5 text-xs font-semibold text-slate-600 truncate max-w-full">
                                                {{ $deal->campaign->name }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-1 shrink-0">
                                        @if($deal->kol->tier)
                                            <span class="text-xs font-mono font-semibold uppercase text-slate-400">
                                                {{ str_replace('_', ' ', $deal->kol->tier) }}
                                            </span>
                                        @endif
                                        @if(! $deal->campaign?->isLocked())
                                            <div
                                                x-data="{
                                                    open: false,
                                                    top: 0,
                                                    left: 0,
                                                    toggle() {
                                                        if (this.open) { this.open = false; return; }
                                                        const rect = this.$refs.trigger.getBoundingClientRect();
                                                        const menuWidth = 192;
                                                        const spaceBelow = window.innerHeight - rect.bottom;
                                                        this.left = Math.max(8, Math.min(rect.right - menuWidth, window.innerWidth - menuWidth - 8));
                                                        this.top = spaceBelow < 210 ? Math.max(8, rect.top - 190) : rect.bottom + 4;
                                                        this.open = true;
                                                    }
                                                }"
                                                @keydown.escape.window="open = false"
                                                @scroll.window="open = false"
                                                class="relative"
                                            >
                                                <button
                                                    x-ref="trigger"
                                                    @click="toggle()"
                                                    type="button"
                                                    class="btn btn-ghost btn-square btn-xs h-6 w-6 min-h-0 text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                                                    title="Menu Aksi"
                                                    aria-label="Aksi untuk {{ $deal->kol->name }}"
                                                >
                                                    <x-icon name="o-ellipsis-vertical" class="h-3.5 w-3.5" />
                                                </button>
                                                <ul
                                                    x-show="open"
                                                    x-cloak
                                                    @click.outside="open = false"
                                                    @click="open = false"
                                                    :style="`top: ${top}px; left: ${left}px;`"
                                                    class="fixed z-[9999] menu w-48 space-y-0.5 rounded-xl border border-slate-200/80 bg-white p-1.5 text-left text-sm font-medium shadow-xl"
                                                >
                                                    <li>
                                                        <button
                                                            type="button"
                                                            wire:click="$dispatch('open-task-manager', { dealId: '{{ $deal->id }}' })"
                                                            class="text-indigo-600 hover:bg-indigo-50"
                                                        >
                                                            <x-icon name="o-clipboard-document-list" class="h-3.5 w-3.5" />
                                                            Kelola Task (VT)
                                                        </button>
                                                    </li>
                                                    <li>
                                                        <button
                                                            type="button"
                                                            wire:click="openEditDeal('{{ $deal->id }}')"
                                                            class="text-slate-700 hover:bg-slate-100"
                                                        >
                                                            <x-icon name="o-pencil-square" class="h-3.5 w-3.5" />
                                                            Edit Rate & Status
                                                        </button>
                                                    </li>
                                                    <li>
                                                        <a
                                                            href="{{ route('messages.index', ['kolId' => $deal->kol_id, 'dealId' => $deal->id]) }}"
                                                            class="text-teal-700 hover:bg-teal-50"
                                                        >
                                                            <x-icon name="o-chat-bubble-left-ellipsis" class="h-3.5 w-3.5" />
                                                            Chat Internal
                                                        </a>
                                                    </li>
                                                    @if($stageKey === 'deal_agreed')
                                                        <li>
                                                            <a
                                                                href="{{ route('campaigns.broadcast', ['campaignId' => $deal->campaign_id]) }}"
                                                                class="text-emerald-600 hover:bg-emerald-50"
                                                            >
                                                                <x-icon name="o-chat-bubble-left-right" class="h-3.5 w-3.5" />
                                                                Kirim SoW
                                                            </a>
                                                        </li>
                                                    @elseif(in_array($stageKey, ['awaiting_draft', 'revision_requested'], true))
                                                        @if(($deal->submissions_count ?? 0) > 0)
                                                            <li>
                                                                <a
                                                                    href="{{ route('videos.reviews') }}"
                                                                    class="text-purple-600 hover:bg-purple-50"
                                                                >
                                                                    <x-icon name="o-video-camera" class="h-3.5 w-3.5" />
                                                                    Buka Video Review
                                                                </a>
                                                            </li>
                                                        @else
                                                            <li class="disabled">
                                                                <span
                                                                    class="text-slate-400 cursor-not-allowed opacity-60"
                                                                    title="KOL belum mengunggah draft video"
                                                                    @click.stop
                                                                >
                                                                    <x-icon name="o-video-camera" class="h-3.5 w-3.5" />
                                                                    Buka Video Review
                                                                </span>
                                                            </li>
                                                        @endif
                                                    @endif
                                                    @if(! in_array($stageKey, ['completed', 'rejected'], true))
                                                        <li class="mt-0.5 border-t border-slate-100 pt-0.5">
                                                            <button
                                                                type="button"
                                                                wire:click="requestTransition('{{ $deal->id }}', 'rejected')"
                                                                class="text-rose-600 hover:bg-rose-50"
                                                            >
                                                                <x-icon name="o-x-mark" class="h-3.5 w-3.5" />
                                                                Tolak Deal
                                                            </button>
                                                        </li>
                                                    @endif
                                                </ul>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                {{-- Products / Persona Tags (Clean Plain Typography) --}}
                                @php
                                    $tags = collect();
                                    foreach($deal->kol->personas->take(2) as $p) { $tags->push($p->name); }
                                    foreach($deal->kol->products->take(2) as $pr) { $tags->push($pr->name); }
                                @endphp
                                @if($tags->isNotEmpty())
                                    <div class="text-xs font-mono text-slate-500 truncate">
                                        {{ $tags->join(' · ') }}
                                    </div>
                                @endif

                                {{-- Rate Card & Phone info --}}
                                <div class="flex items-center justify-between border-t border-slate-100 pt-2 text-xs">
                                    <span class="text-slate-500">Agreed Rate:</span>
                                    <span class="font-mono font-bold text-slate-900">
                                        {{ $deal->agreed_rate ? 'Rp ' . number_format((float)$deal->agreed_rate, 0, ',', '.') : 'Belum Deal' }}
                                    </span>
                                </div>

                                {{-- Task Summary Pill --}}
                                @php
                                    $activeTasks = $deal->tasks->where('status', '!=', 'cancelled');
                                    $publishedTasksCount = $activeTasks->whereIn('status', ['published', 'completed'])->count();
                                @endphp
                                <div class="flex items-center justify-between text-xs font-mono">
                                    @if($activeTasks->isNotEmpty())
                                        <span class="text-slate-600 font-semibold">
                                            {{ $activeTasks->count() }} Task ({{ $publishedTasksCount }}/{{ $activeTasks->count() }} Live)
                                        </span>
                                        <span class="text-slate-400 uppercase truncate max-w-[110px]">
                                            {{ $activeTasks->pluck('platform')->unique()->join(', ') }}
                                        </span>
                                    @else
                                        <span class="text-slate-400">Belum ada task VT</span>
                                    @endif
                                </div>

                                {{-- SoW Sent Indicator --}}
                                @if($deal->sow_sent_at)
                                    <div class="flex items-center gap-1 text-xs font-medium text-emerald-600 bg-emerald-50 rounded px-1.5 py-0.5">
                                        <x-icon name="o-check-circle" class="h-3 w-3" />
                                        SoW terkirim ({{ $deal->sow_sent_at->format('d M H:i') }})
                                    </div>
                                @endif

                                {{-- Revision Badge (when draft requires revision) --}}
                                @if($deal->deal_status === 'revision_requested')
                                    <div class="flex items-center gap-1 text-xs font-semibold text-amber-700 bg-amber-50 border border-amber-200/80 rounded px-1.5 py-0.5">
                                        <x-icon name="o-arrow-path" class="h-3 w-3 shrink-0" />
                                        Perlu Revisi Draft
                                    </div>
                                @endif

                                {{-- Stage Movement Bar --}}
                                @if(! $deal->campaign?->isLocked())
                                <div class="flex items-center justify-between gap-2 border-t border-slate-100 pt-2">
                                    {{-- Backward Button --}}
                                    <div class="shrink-0">
                                        @if($prevStage)
                                            <button
                                                type="button"
                                                wire:click="requestTransition('{{ $deal->id }}', '{{ $prevStage }}')"
                                                title="Pindahkan ke {{ $pipelineStages[$prevStage]['label'] }}"
                                                class="btn btn-ghost btn-xs p-1 text-slate-400 hover:text-slate-700"
                                            >
                                                <x-icon name="o-chevron-left" class="h-3.5 w-3.5" />
                                            </button>
                                        @endif
                                    </div>

                                    {{-- Forward Button --}}
                                    <div class="shrink-0">
                                        @if($nextStage)
                                            <button
                                                type="button"
                                                wire:click="requestTransition('{{ $deal->id }}', '{{ $nextStage }}')"
                                                title="Pindahkan ke {{ $pipelineStages[$nextStage]['label'] }}"
                                                class="btn btn-ghost btn-xs p-1 text-slate-400 hover:text-slate-700"
                                            >
                                                <x-icon name="o-chevron-right" class="h-3.5 w-3.5" />
                                            </button>
                                        @endif
                                    </div>
                                </div>
                                @else
                                    <div class="border-t border-slate-100 pt-2 text-xs font-mono text-slate-400 text-center">
                                        Campaign Selesai · Read-only
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="rounded-lg border border-dashed border-slate-200/80 bg-white/50 p-4 text-center">
                                <span class="text-xs text-slate-400">Tidak ada KOL di tahapan ini</span>
                            </div>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- MODAL EDIT DEAL --}}
    <x-modal wire:model="showEditModal" title="Perbarui Status Deal KOL" class="backdrop-blur-sm">
        <form wire:submit.prevent="saveDeal" class="space-y-4">
            <div class="rounded-lg bg-slate-50 p-3 border border-slate-200/80 text-sm space-y-1">
                <div><span class="text-slate-500">KOL:</span> <span class="font-bold text-slate-900">{{ $editKolName }}</span></div>
                <div><span class="text-slate-500">Kampanye:</span> <span class="font-bold text-slate-900">{{ $editCampaignName }}</span></div>
            </div>

            <div class="space-y-3">
                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Tahapan Deal</label>
                    <select wire:model="editDealStatus" class="select select-bordered select-sm w-full text-sm font-semibold text-slate-800" required>
                        @foreach($allStatusOptions as $stgKey => $stgLabel)
                            <option value="{{ $stgKey }}">{{ $stgLabel }}</option>
                        @endforeach
                    </select>
                    @error('editDealStatus')
                        <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Agreed Rate Card (Rp)</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm text-slate-400">Rp</span>
                        <input
                            type="text"
                            x-on:input="let v = $event.target.value.replace(/\D/g, ''); $event.target.value = v ? new Intl.NumberFormat('id-ID').format(v) : '';"
                            wire:model="editAgreedRate"
                            placeholder="Contoh: 15.000.000"
                            class="input input-bordered input-sm w-full pl-9 font-mono text-sm font-bold text-slate-900"
                        />
                    </div>
                    @error('editAgreedRate')
                        <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="mt-6 flex items-center justify-between border-t border-slate-100 pt-3">
                <button
                    type="button"
                    wire:click="confirmRemoveDeal"
                    class="btn btn-ghost btn-sm text-sm font-semibold text-rose-600 hover:bg-rose-50"
                >
                    Hapus dari Kampanye
                </button>

                <div class="flex items-center gap-2">
                    <button type="button" wire:click="$set('showEditModal', false)" class="btn btn-ghost btn-sm text-sm font-semibold">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm gap-1.5 text-sm font-semibold active:scale-[0.98] transition-transform duration-150 ease-out">
                        <x-icon name="o-check" class="h-4 w-4" />
                        Simpan Perubahan
                    </button>
                </div>
            </div>
        </form>
    </x-modal>

    {{-- MODAL KONFIRMASI PERPINDAHAN FASE KRUSIAL --}}
    <x-modal wire:model="showTransitionModal" class="backdrop-blur-sm" box-class="max-w-sm rounded-2xl border border-slate-200/80 shadow-2xl overflow-hidden p-0">
        @php
            $targetLabel = $allStatusOptions[$transitionTargetStatus] ?? ($pipelineStages[$transitionTargetStatus]['label'] ?? $transitionTargetStatus);
            $isRejectTransition = $transitionTargetStatus === 'rejected';
        @endphp
        <div class="p-6 bg-white space-y-4">
            <div class="flex items-start gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border {{ $isRejectTransition ? 'bg-rose-50 border-rose-200 text-rose-600' : 'bg-primary/10 border-primary/20 text-primary' }}">
                    <x-icon name="{{ $isRejectTransition ? 'o-exclamation-triangle' : 'o-check-badge' }}" class="h-5 w-5" />
                </div>
                <div class="min-w-0">
                    <h3 class="text-sm font-extrabold text-slate-900">
                        Pindahkan ke {{ $targetLabel }}?
                    </h3>
                    <p class="mt-0.5 text-sm text-slate-500">
                        Kreator: <span class="font-bold text-slate-800">{{ $transitionKolName }}</span>
                    </p>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200/80 bg-slate-50/75 px-3.5 py-2.5 text-sm space-y-1">
                <div class="flex items-center justify-between">
                    <span class="text-slate-500">Agreed Rate</span>
                    <span class="font-mono font-bold text-slate-900">{{ $transitionRateLabel }}</span>
                </div>
                @if($transitionNote !== '')
                    <p class="text-xs leading-relaxed text-slate-500 pt-1 border-t border-slate-200/60">
                        {{ $transitionNote }}
                    </p>
                @endif
            </div>

            <div class="flex items-center justify-end gap-2 pt-1">
                <button
                    type="button"
                    wire:click="$set('showTransitionModal', false)"
                    class="btn btn-ghost btn-sm text-sm font-semibold"
                >
                    Batal
                </button>
                <button
                    type="button"
                    wire:click="confirmTransition"
                    class="btn btn-sm text-sm font-bold active:scale-[0.98] transition-transform duration-100 ease-out {{ $isRejectTransition ? 'btn-error text-white' : 'btn-primary' }}"
                >
                    Ya, Pindahkan
                </button>
            </div>
        </div>
    </x-modal>

    {{-- MODAL KONFIRMASI HAPUS DEAL DARI KAMPANYE --}}
    <x-modal wire:model="showDeleteModal" class="backdrop-blur-sm" box-class="max-w-sm rounded-2xl border border-slate-200/80 shadow-2xl overflow-hidden p-0">
        <div class="p-6 text-center bg-white space-y-4">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-50 border border-rose-100 text-rose-600">
                <x-icon name="o-trash" class="h-6 w-6" />
            </div>
            <div>
                <h3 class="text-base font-bold text-slate-900">Hapus KOL dari Kampanye?</h3>
                <p class="text-sm text-slate-500 mt-1.5 leading-relaxed">
                    Apakah Anda yakin ingin mengeluarkan <strong class="text-slate-800">{{ $editKolName }}</strong> dari pipeline kampanye <strong class="text-slate-800">{{ $editCampaignName }}</strong>?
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
                    wire:click="removeDeal"
                    class="btn btn-error btn-sm text-sm text-white font-bold active:scale-[0.98] transition-transform duration-100 ease-out"
                >
                    Ya, Hapus
                </button>
            </div>
        </div>
    </x-modal>

    {{-- MODAL REKOMENDASI KOL CERDAS (HYBRID SPK + GEMINI AI) --}}
    <x-modal wire:model="showRecommendationModal" class="backdrop-blur-md" box-class="max-w-5xl w-full p-0 overflow-hidden rounded-2xl shadow-2xl border border-slate-200/80">
        <div class="flex flex-col max-h-[88vh]">
            {{-- Modal Header --}}
            <div class="px-6 py-4 border-b border-slate-200/80 bg-slate-50/75 flex items-center justify-between shrink-0 pr-14">
                <div>
                    <div class="flex items-center gap-2 text-xs font-mono tracking-wider text-slate-400 uppercase">
                        <span>Decision Support Engine</span>
                        <span>&middot;</span>
                        <span class="text-slate-600 font-bold">Hybrid Multi-Criteria &amp; AI / LLM</span>
                    </div>
                    <h2 class="text-lg font-black text-slate-900 mt-0.5">
                        Rekomendasi Paket KOL untuk {{ $currentCampaign?->name ?? 'Kampanye' }}
                    </h2>
                </div>
            </div>

            {{-- Modal Body (Scrollable) --}}
            <div class="p-6 overflow-y-auto space-y-5 flex-1">
                {{-- Parameter & Filter Toolbar --}}
                <div class="rounded-xl border border-slate-200/90 bg-slate-50/75 p-3.5 shadow-2xs">
                    <div class="grid grid-cols-1 sm:grid-cols-5 gap-2.5 items-end">
                        {{-- Target Platform (Checkbox Dropdown) --}}
                        <div class="relative w-full" x-data="{ open: false }" @click.outside="open = false">
                            <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Platform</label>
                            <button
                                type="button"
                                @click="open = !open"
                                class="btn btn-sm w-full justify-between border border-slate-200 hover:border-slate-300 text-sm font-semibold focus:outline-none transition-colors"
                                :class="open ? 'bg-primary/5 text-primary border-primary/40' : 'bg-white text-slate-800'"
                            >
                                <span class="truncate">
                                    @if(empty($filterPlatforms))
                                        Semua Platform
                                    @else
                                        Platform ({{ count($filterPlatforms) }})
                                    @endif
                                </span>
                                <x-icon name="o-chevron-down" class="h-3.5 w-3.5 text-slate-400 shrink-0 transition-transform duration-150" x-bind:class="open ? 'rotate-180 text-primary' : ''" />
                            </button>
                            <div
                                x-show="open"
                                x-cloak
                                class="absolute left-0 top-full z-30 mt-1 w-full min-w-[180px] rounded-xl border border-slate-200 bg-white p-2 shadow-lg"
                            >
                                <div class="space-y-1">
                                    @foreach(['tiktok' => 'TikTok', 'instagram' => 'Instagram', 'youtube' => 'YouTube'] as $val => $label)
                                        <label class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg hover:bg-slate-50 cursor-pointer select-none text-sm">
                                            <input
                                                type="checkbox"
                                                value="{{ $val }}"
                                                wire:model.live="filterPlatforms"
                                                class="checkbox checkbox-primary checkbox-xs rounded"
                                            />
                                            <span class="font-medium text-slate-700">{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        {{-- Target Tier (Checkbox Dropdown) --}}
                        <div class="relative w-full" x-data="{ open: false }" @click.outside="open = false">
                            <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Fokus Tier</label>
                            <button
                                type="button"
                                @click="open = !open"
                                class="btn btn-sm w-full justify-between border border-slate-200 hover:border-slate-300 text-sm font-semibold focus:outline-none transition-colors"
                                :class="open ? 'bg-primary/5 text-primary border-primary/40' : 'bg-white text-slate-800'"
                            >
                                <span class="truncate">
                                    @if(empty($filterTiers))
                                        Semua Tier
                                    @else
                                        Tier ({{ count($filterTiers) }})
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
                                                wire:model.live="filterTiers"
                                                class="checkbox checkbox-primary checkbox-xs rounded"
                                            />
                                            <span class="font-medium text-slate-700">{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        {{-- Plafon Anggaran Khusus --}}
                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Plafon Budget (Rp)</label>
                            <div class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-2.5 flex items-center text-xs font-medium text-slate-400">Rp</span>
                                <input
                                    type="text"
                                    x-on:input="let v = $event.target.value.replace(/\D/g, ''); $event.target.value = v ? new Intl.NumberFormat('id-ID').format(v) : '';"
                                    wire:model="filterBudgetCap"
                                    placeholder="Pagu alokasi..."
                                    class="input input-bordered input-sm w-full pl-8 font-mono text-sm font-bold text-slate-900"
                                />
                            </div>
                        </div>

                        {{-- Max Bundle Size --}}
                        <div>
                            <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Ukuran Paket</label>
                            <select wire:model="filterMaxBundle" class="select select-bordered select-sm w-full text-sm font-semibold text-slate-800">
                                <option value="3">Maks 3 KOL</option>
                                <option value="5">Maks 5 KOL</option>
                                <option value="10">Maks 10 KOL</option>
                            </select>
                        </div>

                        {{-- Apply Button --}}
                        <div>
                            <button
                                type="button"
                                wire:click="generateRecommendation"
                                class="btn btn-primary btn-sm w-full gap-1.5 text-sm font-semibold active:scale-[0.98] transition-transform duration-100 ease-out"
                            >
                                <x-icon name="o-funnel" class="w-3.5 h-3.5" />
                                Terapkan
                            </button>
                        </div>
                    </div>
                </div>

                @if($isGenerating)
                    <div wire:init="generateRecommendation" class="py-16 text-center space-y-3">
                        <span class="loading loading-spinner loading-md text-primary"></span>
                        <div class="text-sm font-semibold text-slate-700">Mengkalkulasi skor kecocokan multi-kriteria & narasi AI...</div>
                        <div class="text-xs text-slate-400">Memeriksa CPM Brand, target persona produk, dan estimasi reach.</div>
                    </div>
                @elseif(!$recommendationResult || empty($recommendationResult['has_candidates']))
                    <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/50 p-10 text-center space-y-2">
                        <x-icon name="o-information-circle" class="mx-auto h-8 w-8 text-slate-400" />
                        <h4 class="text-sm font-bold text-slate-800">Tidak Ada Kandidat Rekomendasi</h4>
                        <p class="text-xs text-slate-500 max-w-sm mx-auto">
                            {{ $recommendationResult['message'] ?? 'Semua KOL aktif telah terdaftar pada kampanye ini atau belum ada profil KOL yang memenuhi syarat.' }}
                        </p>
                    </div>
                @else
                    {{-- 1. Reactive Metric Summary Bar --}}
                    @php
                        $sm = $this->selectedMetrics;
                        $ai = $recommendationResult['ai_rationale'];
                        $candidates = $recommendationResult['candidates'] ?? [];
                    @endphp

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <x-stat-card
                            label="Estimasi Views"
                            :value="number_format($sm['total_views'], 0, ',', '.')"
                            :sub="'Proyeksi ' . $sm['count'] . ' KOL terpilih'"
                        />
                        <x-stat-card
                            label="Biaya Paket"
                            :value="'Rp ' . number_format($sm['total_cost'], 0, ',', '.')"
                            :sub="'Total rate ' . $sm['count'] . ' KOL terpilih'"
                        />
                        <x-stat-card
                            label="Sisa Budget"
                            :value="'Rp ' . number_format($sm['remaining_budget'], 0, ',', '.')"
                            :sub="$sm['remaining_budget'] < 0 ? 'Peringatan: Melebihi plafon' : 'Dari pagu kampanye'"
                        />
                        <x-stat-card
                            label="Rata-rata CPM"
                            :value="'Rp ' . number_format($sm['bundle_cpm'], 0, ',', '.')"
                            sub="Biaya per 1.000 impresi"
                        />
                    </div>

                    {{-- 2. AI Strategy Narrative Box --}}
                    @if($ai)
                        <div class="rounded-xl border border-slate-200/90 bg-white p-4 space-y-2.5 shadow-2xs">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                                <div class="flex items-center gap-2">
                                    <x-icon name="o-sparkles" class="w-4 h-4 text-amber-500" />
                                    <span class="text-sm font-bold text-slate-800">Strategi Distribusi Media</span>
                                </div>
                                <span class="font-mono text-xs text-slate-500">
                                    @if(($ai['source'] ?? 'heuristic') === 'heuristic')
                                        · Algoritma Heuristik Brand
                                    @else
                                        ✓ {{ $ai['provider_label'] ?? ucfirst((string) $ai['source']) }}@if(!empty($ai['model'])) &middot; {{ $ai['model'] }}@endif
                                    @endif
                                </span>
                            </div>

                            <p class="text-sm leading-relaxed text-slate-700">
                                {{ $ai['executive_summary'] }}
                            </p>

                            @if(!empty($ai['creative_angle']))
                                <div class="pt-1 text-xs font-medium text-slate-600 bg-slate-50/80 p-2.5 rounded-lg border border-slate-100">
                                    <span class="font-bold text-slate-900">Arahan Angle Brief:</span> {{ $ai['creative_angle'] }}
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- 3. Candidates Selection & Scoring Breakdown Table --}}
                    <div class="rounded-xl border border-slate-200/90 bg-white overflow-hidden shadow-2xs">
                        <div class="px-4 py-3 bg-slate-50/75 border-b border-slate-100 flex items-center justify-between">
                            <div class="text-sm font-bold text-slate-800">
                                Peringkat Kandidat KOL ({{ count($candidates) }} Kreator Diurutkan Berdasarkan Skor)
                            </div>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    wire:click="selectAllRecommended"
                                    class="text-xs font-semibold text-slate-600 hover:text-primary transition-colors"
                                >
                                    Pilih Semua
                                </button>
                                <span class="text-slate-300">&middot;</span>
                                <button
                                    type="button"
                                    wire:click="unselectAllRecommended"
                                    class="text-xs font-semibold text-slate-600 hover:text-rose-600 transition-colors"
                                >
                                    Hapus Pilihan
                                </button>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm text-slate-600">
                                <thead class="border-b border-slate-100 bg-slate-50/50 text-xs font-bold uppercase tracking-wider text-slate-500">
                                    <tr>
                                        <th class="py-2.5 px-3 w-10 text-center">Pilih</th>
                                        <th class="py-2.5 px-3 text-left">Kreator & Peran Strategis AI</th>
                                        <th class="py-2.5 px-3 text-center">Efisiensi CPM</th>
                                        <th class="py-2.5 px-3 text-center">Rate Card</th>
                                        <th class="py-2.5 px-3 text-right">Skor Kelayakan SPK</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($candidates as $idx => $item)
                                        @php
                                            $kol = $item['kol'];
                                            $score = $item['scores'];
                                            $eff = $item['effective_metrics'] ?? [];
                                            $effTier = $eff['tier'] ?? $kol->tier;
                                            $effCpm = $eff['cpm_calculated'] ?? $kol->cpm_calculated;
                                            $effCpmStatus = $eff['cpm_status'] ?? $kol->cpm_status;
                                            $effRateCard = (float) ($eff['rate_card'] ?? $kol->rate_card);
                                            $isSelected = in_array($kol->id, $selectedKolIds);
                                            $roleInfo = $ai['roles'][$kol->id] ?? null;

                                            $cpmStatusText = match($effCpmStatus) {
                                                'worth_it' => '✓ Layak',
                                                'bagus' => '✓ Bagus',
                                                'ok' => '· Cukup',
                                                'perlu_diperbaiki' => '! Evaluasi',
                                                'gagal' => '✕ Gagal',
                                                default => '—',
                                            };
                                        @endphp
                                        <tr class="hover:bg-slate-50/60 transition-colors {{ $isSelected ? 'bg-amber-50/20' : '' }}">
                                            {{-- Selection Checkbox --}}
                                            <td class="py-3 px-3 text-center">
                                                <input
                                                    type="checkbox"
                                                    wire:click="toggleSelectKol('{{ $kol->id }}')"
                                                    @checked($isSelected)
                                                    class="checkbox checkbox-primary checkbox-xs rounded"
                                                />
                                            </td>

                                            {{-- KOL Info & Strategic Role --}}
                                            <td class="py-3 px-3 text-left">
                                                <div class="flex items-center gap-2">
                                                    <span class="font-mono text-xs text-slate-400 font-bold">#{{ $idx + 1 }}</span>
                                                    <span class="font-bold text-slate-900">{{ $kol->name }}</span>
                                                    @if($effTier)
                                                        <span class="font-mono text-xs text-slate-400">· {{ strtoupper(str_replace('_', ' ', $effTier)) }}</span>
                                                    @endif
                                                </div>

                                                @if($roleInfo)
                                                    <div class="mt-1 text-xs text-slate-700 font-medium">
                                                        <span class="font-bold text-amber-700">{{ $roleInfo['title'] }}:</span>
                                                        <span class="text-slate-500">{{ $roleInfo['rationale'] }}</span>
                                                    </div>
                                                @endif

                                                @if($kol->personas->isNotEmpty())
                                                    <div class="mt-0.5 font-mono text-xs text-slate-400">
                                                        Persona: {{ $kol->personas->pluck('name')->implode(', ') }}
                                                    </div>
                                                @endif

                                                @php $cb = $score['content_breakdown'] ?? null; @endphp
                                                @if(!empty($cb['has_contents']))
                                                    <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 font-mono text-xs text-slate-500">
                                                        <span><strong class="text-slate-700">Views</strong> {{ number_format($cb['avg_views'], 0, ',', '.') }}</span>
                                                        <span>&middot;</span>
                                                        <span><strong class="text-slate-700">Likes</strong> {{ number_format($cb['avg_likes'], 0, ',', '.') }}</span>
                                                        <span>&middot;</span>
                                                        <span><strong class="text-slate-700">Komen</strong> {{ number_format($cb['avg_comments'], 0, ',', '.') }}</span>
                                                        <span>&middot;</span>
                                                        <span><strong class="text-slate-700">Saves</strong> {{ number_format($cb['avg_saves'], 0, ',', '.') }}</span>
                                                        <span>&middot;</span>
                                                        <span><strong class="text-slate-700">Shares</strong> {{ number_format($cb['avg_shares'], 0, ',', '.') }}</span>
                                                    </div>
                                                @elseif(!empty($cb['avg_views']))
                                                    <div class="mt-1 font-mono text-xs text-slate-400">
                                                        Avg Views: {{ number_format($cb['avg_views'], 0, ',', '.') }}
                                                    </div>
                                                @endif
                                            </td>

                                            {{-- CPM Status --}}
                                            <td class="py-3 px-3 text-center font-mono">
                                                @if($effCpm > 0)
                                                    <div class="font-bold text-slate-900">
                                                        Rp {{ number_format($effCpm, 0, ',', '.') }}
                                                    </div>
                                                    <div class="text-xs text-slate-500">
                                                        {{ $cpmStatusText }}
                                                    </div>
                                                @else
                                                    <span class="text-slate-400">—</span>
                                                @endif
                                            </td>

                                            {{-- Rate Card (Editable Offer) --}}
                                            <td class="py-3 px-3 text-center font-mono">
                                                <div class="relative mx-auto w-32">
                                                    <span class="pointer-events-none absolute inset-y-0 left-2 flex items-center text-xs text-slate-400">Rp</span>
                                                    <input
                                                        type="text"
                                                        wire:model.live.debounce.300ms="customRates.{{ $kol->id }}"
                                                        x-on:input="let v = $event.target.value.replace(/\D/g, ''); $event.target.value = v ? new Intl.NumberFormat('id-ID').format(v) : '';"
                                                        aria-label="Rate penawaran {{ $kol->name }}"
                                                        class="input input-bordered input-xs w-full pl-6 pr-2 text-right font-mono text-xs font-bold text-slate-900 rounded-md"
                                                    />
                                                </div>
                                            </td>

                                            {{-- Total Score --}}
                                            <td class="py-3 px-3 text-right">
                                                <div class="font-mono text-sm font-black text-slate-900">
                                                    {{ number_format($score['total'], 1) }} <span class="text-xs font-normal text-slate-400">/ 100</span>
                                                </div>
                                                <div class="font-mono text-xs text-slate-400">
                                                    P: {{ $score['persona'] }} · CPM: {{ $score['cpm'] }} · Perf: {{ $score['performance'] }} · Re: {{ $score['rehire'] }}
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Modal Footer --}}
            <div class="px-6 py-3.5 border-t border-slate-200/80 bg-slate-50/75 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 shrink-0">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 text-sm text-slate-600 font-medium">
                    @if(!empty($recommendationResult['has_candidates']))
                        <div>
                            <span class="font-bold text-slate-900">{{ $this->selectedMetrics['count'] }} KOL Terpilih</span>
                            <span class="text-slate-400">&middot;</span>
                            <span class="font-mono">Total Rate: Rp {{ number_format($this->selectedMetrics['total_cost'], 0, ',', '.') }}</span>
                        </div>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer select-none text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-lg px-2.5 py-1 hover:border-primary/40 transition-colors">
                            <input type="checkbox" wire:model="autoCreateTasks" class="checkbox checkbox-primary checkbox-xs rounded" />
                            <span>Buat draft task VT otomatis</span>
                        </label>
                    @endif
                </div>

                <div class="flex items-center gap-2 self-end sm:self-auto">
                    @if(!empty($recommendationResult['has_candidates']))
                        <button
                            type="button"
                            wire:click="generateRecommendation"
                            class="btn btn-ghost btn-sm gap-1 text-sm font-semibold text-slate-600 hover:text-slate-900"
                            title="Hitung ulang rekomendasi"
                        >
                            <x-icon name="o-arrow-path" class="w-3.5 h-3.5" />
                            Hitung Ulang
                        </button>
                    @endif

                    <button
                        type="button"
                        wire:click="$set('showRecommendationModal', false)"
                        class="btn btn-ghost btn-sm text-sm font-semibold"
                    >
                        Tutup
                    </button>

                    @if(!empty($recommendationResult['has_candidates']))
                        <button
                            type="button"
                            wire:click="assignSelectedToPipeline"
                            class="btn btn-primary btn-sm gap-1.5 text-sm font-semibold active:scale-[0.98] transition-transform duration-100 ease-out"
                        >
                            <x-icon name="o-user-plus" class="w-4 h-4" />
                            Tugaskan ke Pipeline
                        </button>
                    @endif
                </div>
            </div>
        </div>
    </x-modal>

    <livewire:campaigns.task-manager-modal />
</div>
