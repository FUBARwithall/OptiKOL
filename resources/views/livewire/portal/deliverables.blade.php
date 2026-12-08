<div class="space-y-6">
    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 text-xs font-mono tracking-wider text-slate-400 uppercase">
                <span>KOL Portal / My Deliverables</span>
                <span>&middot;</span>
                <span class="font-bold text-slate-600">{{ $deals->count() }} Kampanye</span>
            </div>
            <h1 class="text-2xl font-black tracking-tight text-slate-900 mt-1">
                My Deliverables
            </h1>
            <p class="text-sm sm:text-sm text-slate-500 mt-0.5">
                Ringkasan nilai kerja sama, rincian produk & SoW brief, serta progres tiap kampanye.
            </p>
        </div>

        <div class="flex items-center gap-2 self-start sm:self-auto">
            <a
                href="{{ route('portal.submissions') }}"
                class="btn btn-primary btn-sm gap-1.5 text-sm font-semibold shadow-xs active:scale-[0.98] transition-transform duration-100 ease-out"
            >
                <x-icon name="o-arrow-up-tray" class="h-4 w-4" />
                Submit Video Draft
            </a>
        </div>
    </div>

    @if(! $kol)
        <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/60 p-10 text-center space-y-2">
            <x-icon name="o-user-circle" class="mx-auto h-9 w-9 text-slate-400" />
            <h3 class="text-sm font-bold text-slate-800">Profil Kreator Belum Ditautkan</h3>
            <p class="text-sm text-slate-500 max-w-md mx-auto">
                Akun Anda belum terhubung dengan data KOL Brand. Hubungi KOL Specialist agar profil Anda ditautkan.
            </p>
        </div>
    @else
        {{-- DEAL & PAYOUT SUMMARY --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <x-stat-card
                label="Total Nilai Deal Disepakati"
                :value="'Rp ' . number_format($totalAgreedValue, 0, ',', '.')"
                :sub="$agreedDealsCount . ' kampanye berstatus deal'"
            />
            <x-stat-card
                label="Draft Lolos Review"
                :value="number_format($approvedDealsCount)"
                sub="Kampanye dengan draft disetujui"
            />
            <x-stat-card
                label="Konten Sudah Tayang"
                :value="number_format($publishedDealsCount)"
                sub="Tautan live tercatat di Brand"
            />
        </div>

        {{-- FILTER TOOLBAR --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-3.5 shadow-2xs">
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3">
                <div class="relative w-full sm:w-72">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                        <x-icon name="o-magnifying-glass" class="h-3.5 w-3.5" />
                    </span>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari nama kampanye..."
                        class="input input-bordered input-sm pl-9 text-sm w-full text-slate-800"
                    />
                </div>

                <select
                    wire:model.live="statusFilter"
                    class="select select-bordered select-sm text-sm font-semibold text-slate-800 w-full sm:w-56"
                >
                    <option value="all">Semua Tahapan Deal</option>
                    <option value="contacted">Contacted / Outreach</option>
                    <option value="negotiating">Negotiating</option>
                    <option value="deal_agreed">Deal Agreed</option>
                    <option value="product_sent">Product Sent</option>
                    <option value="awaiting_draft">Awaiting Draft</option>
                </select>
            </div>
        </div>

        {{-- DELIVERABLES CARDS LIST --}}
        <div class="space-y-4">
            @forelse($deals as $deal)
                @php
                    $camp = $deal->campaign;
                    $isCancelled = $deal->deal_status === 'rejected';
                    $isDealAgreed = in_array($deal->deal_status, ['deal_agreed', 'confirmed', 'product_sent', 'awaiting_draft', 'revision_requested', 'completed'], true);
                    $isDraftApproved = $deal->submissions->whereIn('status', ['approved', 'published'])->isNotEmpty();
                    $isPublished = $deal->submissions->contains('status', 'published') || $deal->contents->isNotEmpty();

                    $stageText = match($deal->deal_status) {
                        'deal_agreed', 'confirmed' => 'Deal Agreed',
                        'product_sent' => 'Product Sent',
                        'awaiting_draft' => 'Awaiting Draft',
                        'revision_requested' => 'Perlu Revisi',
                        'completed' => 'Completed',
                        'negotiating' => 'Negotiating',
                        'rejected' => 'Cancelled',
                        default => 'Contacted',
                    };
                    $stageBadgeClass = match($deal->deal_status) {
                        'deal_agreed', 'confirmed' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                        'product_sent' => 'bg-blue-50 text-blue-700 border-blue-200',
                        'awaiting_draft', 'revision_requested' => 'bg-amber-50 text-amber-700 border-amber-200',
                        'completed' => 'bg-teal-50 text-teal-700 border-teal-200',
                        'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                    };
                    $activeTasks = $deal->tasks->where('status', '!=', 'cancelled');
                @endphp

                <div class="rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-2xs">
                    {{-- Campaign Deal Header --}}
                    <div class="p-4 sm:p-5 space-y-3">
                        <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                            <div class="space-y-1.5 min-w-0">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <h3 class="text-base font-bold text-slate-900">{{ $camp?->name ?? 'Kampanye' }}</h3>
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $stageBadgeClass }}">
                                        {{ $stageText }}
                                    </span>
                                </div>

                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                                    @if($camp?->start_date && $camp?->end_date)
                                        <span class="inline-flex items-center gap-1 font-mono text-slate-600">
                                            <x-icon name="o-calendar" class="h-3.5 w-3.5 text-slate-400" />
                                            {{ $camp->start_date->format('d M Y') }} – {{ $camp->end_date->format('d M Y') }}
                                        </span>
                                    @endif
                                    @if($camp && $camp->products->isNotEmpty())
                                        <span class="truncate">
                                            Produk: <strong class="font-medium text-slate-700">{{ $camp->products->pluck('name')->implode(', ') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between lg:justify-end gap-3 shrink-0">
                                <div class="text-left lg:text-right">
                                    <div class="text-xs font-mono uppercase tracking-wider text-slate-400">Agreed Rate</div>
                                    <div class="font-mono text-base font-bold text-slate-900 whitespace-nowrap">
                                        Rp {{ number_format((float) ($deal->agreed_rate ?? $kol->rate_card ?? 0), 0, ',', '.') }}
                                    </div>
                                </div>

                                <div class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        wire:click="openSowModal('{{ $deal->id }}')"
                                        class="btn btn-ghost btn-sm text-sm font-semibold text-slate-700"
                                    >
                                        Brief & Produk
                                    </button>
                                    <a
                                        href="{{ route('portal.submissions', ['campaignKolId' => $deal->id]) }}"
                                        class="btn btn-outline btn-sm text-sm font-semibold border-slate-300"
                                    >
                                        Upload Draft
                                    </a>
                                </div>
                            </div>
                        </div>

                        {{-- Deal Progress Stepper --}}
                        @if(! $isCancelled)
                            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 text-xs font-mono">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-emerald-600 font-semibold">✓ Negosiasi</span>
                                    <span class="text-slate-300">&rarr;</span>
                                    <span class="{{ $isDealAgreed ? 'text-emerald-600 font-semibold' : 'text-slate-400' }}">
                                        {{ $isDealAgreed ? '✓' : '·' }} Deal
                                    </span>
                                    <span class="text-slate-300">&rarr;</span>
                                    <span class="{{ $isDraftApproved ? 'text-emerald-600 font-semibold' : 'text-slate-400' }}">
                                        {{ $isDraftApproved ? '✓' : '·' }} Approved
                                    </span>
                                    <span class="text-slate-300">&rarr;</span>
                                    <span class="{{ $isPublished ? 'text-emerald-600 font-semibold' : 'text-slate-400' }}">
                                        {{ $isPublished ? '✓' : '·' }} Published
                                    </span>
                                </div>
                                <span class="text-slate-500">
                                    Total Draft: <strong class="text-slate-800">{{ $deal->submissions->count() }}</strong>
                                </span>
                            </div>
                        @endif
                    </div>

                    {{-- Task Deliverables List --}}
                    @if($activeTasks->isNotEmpty())
                        <div class="border-t border-slate-100 bg-slate-50/50 divide-y divide-slate-100">
                            @foreach($activeTasks as $task)
                                <div class="px-4 sm:px-5 py-3 flex flex-col md:flex-row md:items-center justify-between gap-3">
                                    <div class="min-w-0 space-y-0.5">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="inline-flex items-center rounded bg-slate-900 px-2 py-0.5 font-mono text-xs font-bold text-white whitespace-nowrap">
                                                VT #{{ $task->task_number }}
                                            </span>
                                            <span class="text-sm font-semibold text-slate-900">{{ $task->title }}</span>
                                            <span class="font-mono text-xs uppercase text-slate-400 whitespace-nowrap">
                                                {{ $task->platform }} &middot; {{ $task->contentTypeLabel() }}
                                            </span>
                                        </div>
                                        @if($task->creative_concept)
                                            <p class="text-xs text-slate-500">{{ $task->creative_concept }}</p>
                                        @endif
                                    </div>

                                    <div class="flex flex-wrap items-center gap-3 md:gap-4 shrink-0 text-xs">
                                        <span class="font-mono text-slate-600 whitespace-nowrap">
                                            {{ $task->due_date ? 'Target: ' . $task->due_date->format('d M Y') : 'Fleksibel' }}
                                        </span>
                                        @if((float) $task->budget > 0)
                                            <span class="font-mono font-semibold text-slate-700 whitespace-nowrap">
                                                Rp {{ number_format((float) $task->budget, 0, ',', '.') }}
                                            </span>
                                        @endif
                                        <span class="inline-block px-2 py-0.5 rounded border text-xs font-semibold whitespace-nowrap {{ $task->statusBadgeClass() }}">
                                            {{ $task->statusLabel() }}
                                        </span>
                                        <span class="font-mono text-slate-500 whitespace-nowrap">
                                            {{ $task->submissions->count() }} draft
                                        </span>
                                        <a
                                            href="{{ route('portal.submissions', ['campaignKolId' => $deal->id, 'campaignTaskId' => $task->id]) }}"
                                            class="text-xs font-semibold text-primary hover:underline whitespace-nowrap"
                                        >
                                            Upload VT #{{ $task->task_number }} &rarr;
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            @empty
                <div class="rounded-2xl border border-slate-200/80 bg-white py-12 text-center text-sm text-slate-400">
                    Belum ada penugasan kampanye yang sesuai filter.
                </div>
            @endforelse
        </div>
    @endif

    {{-- MODAL DETAIL SOW & PRODUK --}}
    <x-modal wire:model="showSowModal" class="backdrop-blur-sm" box-class="max-w-2xl rounded-2xl border border-slate-200/80 shadow-2xl">
        <div class="space-y-4">
            <div class="border-b border-slate-100 pb-3 pr-10">
                <div class="text-xs font-mono uppercase tracking-wider text-slate-400">Statement of Work (SoW) &middot; {{ $sowStatusLabel }}</div>
                <h3 class="text-base font-bold text-slate-900 mt-0.5">{{ $sowCampaignName }}</h3>
                <div class="mt-2 flex flex-wrap items-center gap-3 text-xs font-mono text-slate-600">
                    <span>Periode: <strong class="text-slate-800">{{ $sowPeriod }}</strong></span>
                    <span>&middot;</span>
                    <span>Rate: <strong class="text-slate-800">{{ $sowAgreedRate }}</strong></span>
                </div>
                <div class="mt-1 text-xs text-slate-500">
                    Status Pengiriman: <span class="font-semibold text-slate-700">{{ $sowShipmentStatus }}</span>
                </div>
            </div>

            @if($sowObjective !== '')
                <div class="rounded-xl border border-slate-200/80 bg-white p-3.5">
                    <div class="text-xs font-mono uppercase tracking-wider text-slate-400">Objective Kampanye</div>
                    <p class="mt-1 text-sm text-slate-700 leading-relaxed">{{ $sowObjective }}</p>
                </div>
            @endif

            @if(! empty($sowProducts))
                <div class="space-y-2">
                    <div class="text-xs font-mono uppercase tracking-wider text-slate-400">Produk Kampanye ({{ count($sowProducts) }})</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach($sowProducts as $prod)
                            <div class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3 space-y-1">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="text-sm font-bold text-slate-900">{{ $prod['name'] }}</div>
                                    @if($prod['price'])
                                        <span class="font-mono text-xs font-semibold text-slate-700 shrink-0">{{ $prod['price'] }}</span>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-2 font-mono text-xs text-slate-400">
                                    @if($prod['category'])
                                        <span>{{ $prod['category'] }}</span>
                                    @endif
                                    @if($prod['sku'])
                                        <span>SKU: {{ $prod['sku'] }}</span>
                                    @endif
                                </div>
                                @if($prod['description'])
                                    <p class="text-xs text-slate-600 leading-relaxed pt-0.5">{{ $prod['description'] }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="space-y-1.5">
                <div class="text-xs font-mono uppercase tracking-wider text-slate-400">Panduan Brief & SoW</div>
                <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-4 text-sm text-slate-700 whitespace-pre-line leading-relaxed max-h-64 overflow-y-auto">
                    {{ $sowText }}
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="button" wire:click="$set('showSowModal', false)" class="btn btn-ghost btn-sm text-sm font-semibold">
                    Tutup
                </button>
            </div>
        </div>
    </x-modal>
</div>
