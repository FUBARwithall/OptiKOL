<div class="space-y-6">
    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 text-[11px] font-mono tracking-wider text-slate-400 uppercase">
                <span>KOL Portal / My Deliverables</span>
                <span>&middot;</span>
                <span class="font-bold text-slate-600">{{ $deals->count() }} Kampanye</span>
            </div>
            <h1 class="text-2xl font-black tracking-tight text-slate-900 mt-1">
                My Deliverables
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Ringkasan nilai kerja sama, rincian produk Torch & SoW brief, serta progres tiap kampanye.
            </p>
        </div>

        <div class="flex items-center gap-2 self-start sm:self-auto">
            <a
                href="{{ route('portal.submissions') }}"
                class="btn btn-primary btn-sm gap-1.5 text-xs font-semibold shadow-xs active:scale-[0.98] transition-transform duration-100 ease-out"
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
            <p class="text-xs text-slate-500 max-w-md mx-auto">
                Akun Anda belum terhubung dengan data KOL Torch. Hubungi KOL Specialist Torch agar profil Anda ditautkan.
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
                sub="Tautan live tercatat di Torch"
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
                        class="input input-bordered input-sm pl-9 text-xs w-full text-slate-800"
                    />
                </div>

                <select
                    wire:model.live="statusFilter"
                    class="select select-bordered select-sm text-xs font-semibold text-slate-800 w-full sm:w-56"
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

        {{-- DELIVERABLES TABLE --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-2xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/75 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3 px-4 text-left">Kampanye & Produk</th>
                            <th class="py-3 px-4 text-center">Periode</th>
                            <th class="py-3 px-4 text-center">Agreed Rate</th>
                            <th class="py-3 px-4 text-left">Progres & Tahapan</th>
                            <th class="py-3 px-4 text-center">Draft</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($deals as $deal)
                            @php
                                $camp = $deal->campaign;
                                $isCancelled = $deal->deal_status === 'rejected';
                                $isDealAgreed = in_array($deal->deal_status, ['deal_agreed', 'confirmed', 'product_sent', 'awaiting_draft']);
                                $isDraftApproved = $deal->submissions->whereIn('status', ['approved', 'published'])->isNotEmpty();
                                $isPublished = $deal->submissions->contains('status', 'published') || $deal->contents->isNotEmpty();

                                $stageText = match($deal->deal_status) {
                                    'deal_agreed', 'confirmed' => '✓ Deal Agreed',
                                    'product_sent' => '· Product Sent (Produk Dikirim)',
                                    'awaiting_draft' => '! Awaiting Draft',
                                    'negotiating' => '· Negotiating',
                                    'rejected' => '✕ Cancelled',
                                    default => '· Contacted',
                                };
                                $stageClass = match($deal->deal_status) {
                                    'deal_agreed', 'confirmed' => 'text-emerald-600 font-semibold',
                                    'product_sent' => 'text-blue-700 font-semibold',
                                    'awaiting_draft' => 'text-amber-600 font-semibold',
                                    'rejected' => 'text-rose-600 font-medium',
                                    default => 'text-slate-700 font-medium',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="py-3 px-4 text-left">
                                    <div class="font-bold text-slate-900">{{ $camp?->name ?? 'Kampanye Torch' }}</div>
                                    @if($camp && $camp->products->isNotEmpty())
                                        <div class="text-[11px] text-slate-500 mt-0.5">
                                            Produk: {{ $camp->products->pluck('name')->implode(', ') }}
                                        </div>
                                    @endif
                                </td>

                                <td class="py-3 px-4 text-center font-mono text-[11px] text-slate-700">
                                    @if($camp?->start_date && $camp?->end_date)
                                        {{ $camp->start_date->format('d M Y') }} – {{ $camp->end_date->format('d M Y') }}
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>

                                <td class="py-3 px-4 text-center font-mono font-bold text-slate-900">
                                    Rp {{ number_format((float) ($deal->agreed_rate ?? $kol->rate_card ?? 0), 0, ',', '.') }}
                                </td>

                                <td class="py-3 px-4 text-left">
                                    <div class="{{ $stageClass }}">{{ $stageText }}</div>
                                    @if(! $isCancelled)
                                        <div class="mt-1 flex flex-wrap items-center gap-1.5 font-mono text-[10px]">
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
                                    @endif
                                </td>

                                <td class="py-3 px-4 text-center font-mono text-slate-800 font-semibold">
                                    {{ $deal->submissions->count() }}
                                </td>

                                <td class="py-3 px-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            wire:click="openSowModal('{{ $deal->id }}')"
                                            class="btn btn-ghost btn-xs text-xs font-semibold text-slate-700"
                                        >
                                            Brief & Produk
                                        </button>
                                        <a
                                            href="{{ route('portal.submissions', ['campaignKolId' => $deal->id]) }}"
                                            class="btn btn-outline btn-xs text-xs font-semibold border-slate-300"
                                        >
                                            Upload Draft
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            @foreach($deal->tasks->where('status', '!=', 'cancelled') as $task)
                                <tr class="bg-slate-50/50 text-[11px]">
                                    <td class="py-2 pl-8 pr-4">
                                        <div class="flex items-center gap-2">
                                            <span class="font-mono text-[10px] font-bold text-slate-600">VT #{{ $task->task_number }}</span>
                                            <span class="font-semibold text-slate-800">{{ $task->title }}</span>
                                            <span class="font-mono text-[10px] uppercase text-slate-400">{{ $task->platform }} · {{ $task->contentTypeLabel() }}</span>
                                        </div>
                                        @if($task->creative_concept)
                                            <div class="text-[10px] text-slate-500 mt-0.5">{{ $task->creative_concept }}</div>
                                        @endif
                                    </td>
                                    <td class="py-2 px-4 text-center font-mono text-[10px] text-slate-600">
                                        {{ $task->due_date ? 'Target: ' . $task->due_date->format('d M Y') : 'Fleksibel' }}
                                    </td>
                                    <td class="py-2 px-4 text-center font-mono text-[11px] text-slate-600">
                                        {{ (float) $task->budget > 0 ? 'Rp ' . number_format((float) $task->budget, 0, ',', '.') : '—' }}
                                    </td>
                                    <td class="py-2 px-4 text-left">
                                        <span class="inline-block px-2 py-0.5 rounded border text-[10px] font-semibold {{ $task->statusBadgeClass() }}">
                                            {{ $task->statusLabel() }}
                                        </span>
                                    </td>
                                    <td class="py-2 px-4 text-center font-mono text-slate-700">
                                        {{ $task->submissions->count() }}
                                    </td>
                                    <td class="py-2 px-4 text-right">
                                        <a
                                            href="{{ route('portal.submissions', ['campaignKolId' => $deal->id, 'campaignTaskId' => $task->id]) }}"
                                            class="text-[11px] font-semibold text-primary hover:underline"
                                        >
                                            Upload VT #{{ $task->task_number }} &rarr;
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-xs text-slate-400">
                                    Belum ada penugasan kampanye yang sesuai filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- MODAL DETAIL SOW & PRODUK --}}
    <x-modal wire:model="showSowModal" class="backdrop-blur-sm" box-class="max-w-2xl rounded-2xl border border-slate-200/80 shadow-2xl">
        <div class="space-y-4">
            <div class="border-b border-slate-100 pb-3 pr-10">
                <div class="text-[10px] font-mono uppercase tracking-wider text-slate-400">Statement of Work (SoW) &middot; {{ $sowStatusLabel }}</div>
                <h3 class="text-base font-bold text-slate-900 mt-0.5">{{ $sowCampaignName }}</h3>
                <div class="mt-2 flex flex-wrap items-center gap-3 text-[11px] font-mono text-slate-600">
                    <span>Periode: <strong class="text-slate-800">{{ $sowPeriod }}</strong></span>
                    <span>&middot;</span>
                    <span>Rate: <strong class="text-slate-800">{{ $sowAgreedRate }}</strong></span>
                </div>
                <div class="mt-1 text-[11px] text-slate-500">
                    Status Pengiriman: <span class="font-semibold text-slate-700">{{ $sowShipmentStatus }}</span>
                </div>
            </div>

            @if($sowObjective !== '')
                <div class="rounded-xl border border-slate-200/80 bg-white p-3.5">
                    <div class="text-[10px] font-mono uppercase tracking-wider text-slate-400">Objective Kampanye</div>
                    <p class="mt-1 text-xs text-slate-700 leading-relaxed">{{ $sowObjective }}</p>
                </div>
            @endif

            @if(! empty($sowProducts))
                <div class="space-y-2">
                    <div class="text-[10px] font-mono uppercase tracking-wider text-slate-400">Produk Kampanye Torch ({{ count($sowProducts) }})</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach($sowProducts as $prod)
                            <div class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3 space-y-1">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="text-xs font-bold text-slate-900">{{ $prod['name'] }}</div>
                                    @if($prod['price'])
                                        <span class="font-mono text-[11px] font-semibold text-slate-700 shrink-0">{{ $prod['price'] }}</span>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-2 font-mono text-[10px] text-slate-400">
                                    @if($prod['category'])
                                        <span>{{ $prod['category'] }}</span>
                                    @endif
                                    @if($prod['sku'])
                                        <span>SKU: {{ $prod['sku'] }}</span>
                                    @endif
                                </div>
                                @if($prod['description'])
                                    <p class="text-[11px] text-slate-600 leading-relaxed pt-0.5">{{ $prod['description'] }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="space-y-1.5">
                <div class="text-[10px] font-mono uppercase tracking-wider text-slate-400">Panduan Brief & SoW</div>
                <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-4 text-xs text-slate-700 whitespace-pre-line leading-relaxed max-h-64 overflow-y-auto">
                    {{ $sowText }}
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="button" wire:click="$set('showSowModal', false)" class="btn btn-ghost btn-sm text-xs font-semibold">
                    Tutup
                </button>
            </div>
        </div>
    </x-modal>
</div>
