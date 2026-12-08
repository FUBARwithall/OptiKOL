<div class="space-y-6">
    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 pb-4 border-b border-slate-200/80">
        <div>
            <div class="flex flex-wrap items-center gap-2 text-xs font-mono tracking-wider text-slate-400 uppercase">
                <a href="{{ route('campaigns.index') }}" class="hover:text-slate-700">Campaigns</a>
                <span>/</span>
                <span class="font-bold text-slate-600">{{ strtoupper($campaign->status) }}</span>
                @if($campaign->isLocked())
                    <span>&middot;</span>
                    <span class="text-slate-500">Terkunci (Read-only)</span>
                @endif
            </div>
            <h1 class="text-2xl font-black tracking-tight text-slate-900 mt-1">
                {{ $campaign->name }}
            </h1>
            <div class="mt-1 flex flex-wrap items-center gap-3 text-sm text-slate-500 font-mono">
                <span>
                    Periode:
                    @if($campaign->start_date && $campaign->end_date)
                        {{ $campaign->start_date->format('d M Y') }} – {{ $campaign->end_date->format('d M Y') }}
                    @elseif($campaign->start_date)
                        Mulai {{ $campaign->start_date->format('d M Y') }}
                    @else
                        Fleksibel
                    @endif
                </span>
                @if($campaign->creator)
                    <span>&middot;</span>
                    <span>PIC: {{ $campaign->creator->name }}</span>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
            <a href="{{ route('campaigns.index') }}" class="btn btn-ghost btn-sm border border-slate-300 text-sm font-semibold">
                &larr; Daftar Campaign
            </a>
            @if(! $campaign->isLocked())
                <button
                    type="button"
                    wire:click="openEditModal"
                    class="btn btn-outline btn-sm border-slate-300 text-sm font-semibold gap-1.5"
                >
                    <x-icon name="o-pencil-square" class="w-3.5 h-3.5" />
                    Edit Campaign
                </button>
            @endif
            <a href="{{ route('campaigns.pipeline', ['campaignId' => $campaign->id]) }}" class="btn btn-outline btn-sm border-slate-300 text-sm font-semibold">
                Deal Pipeline
            </a>
            <a href="{{ route('campaigns.broadcast', ['campaignId' => $campaign->id]) }}" class="btn btn-primary btn-sm text-sm font-semibold">
                SoW Broadcast
            </a>
        </div>
    </div>

    {{-- KPI SUMMARY --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <x-stat-card
            label="Realisasi Anggaran"
            :value="'Rp ' . number_format($allocated, 0, ',', '.')"
            :sub="'Plafon Rp ' . number_format($budget, 0, ',', '.') . ' (' . $utilizationPct . '%)'"
        />
        <x-stat-card
            label="KOL Terlibat"
            :value="number_format($deals->count())"
            :sub="$agreedCount . ' deal disepakati'"
        />
        <x-stat-card
            label="Views Aktual (H+7)"
            :value="number_format($actualViews, 0, ',', '.')"
            :sub="$campaign->target_views ? 'Target: ' . number_format($campaign->target_views, 0, ',', '.') : 'Belum ada target views'"
        />
        <x-stat-card
            label="Rata-rata ER Aktual"
            :value="$avgEr !== null ? number_format($avgEr, 2) . '%' : '—'"
            :sub="$campaign->target_er !== null ? 'Target: ' . number_format((float) $campaign->target_er, 2) . '%' : 'Belum ada target ER'"
        />
    </div>

    {{-- BRIEF & PRODUCTS --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-7 rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-2xs">
            <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/75">
                <h2 class="text-sm font-bold text-slate-900">Objective & Statement of Work (SoW)</h2>
            </div>
            <div class="p-5 space-y-4 text-sm text-slate-700">
                <div>
                    <div class="text-xs font-mono uppercase tracking-wider text-slate-400">Objective</div>
                    <p class="mt-1 leading-relaxed">{{ $campaign->objective ?: 'Belum ada objective tertulis.' }}</p>
                </div>

                @if($campaign->description)
                    <div class="pt-3 border-t border-slate-100">
                        <div class="text-xs font-mono uppercase tracking-wider text-slate-400">Deskripsi</div>
                        <p class="mt-1 leading-relaxed">{{ $campaign->description }}</p>
                    </div>
                @endif

                <div class="pt-3 border-t border-slate-100">
                    <div class="text-xs font-mono uppercase tracking-wider text-slate-400">Panduan SoW</div>
                    <div class="mt-1.5 rounded-xl bg-slate-50 border border-slate-200/80 p-3.5 whitespace-pre-line leading-relaxed">
                        {{ $campaign->sow ?: 'Belum ada rincian SoW.' }}
                    </div>
                </div>
            </div>
        </div>

        <div class="lg:col-span-5 rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-2xs">
            <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/75 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Produk Kampanye</h2>
                <span class="font-mono text-xs text-slate-500">{{ $campaign->products->count() }} produk</span>
            </div>

            @if($campaign->products->isEmpty())
                <div class="p-6 text-center text-sm text-slate-400">
                    Belum ada produk yang ditautkan ke campaign ini.
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($campaign->products as $prod)
                        <div class="p-4 space-y-1">
                            <div class="flex items-start justify-between gap-2">
                                <span class="text-sm font-bold text-slate-900">{{ $prod->name }}</span>
                                @if($prod->price !== null)
                                    <span class="font-mono text-xs font-semibold text-slate-700 shrink-0">
                                        Rp {{ number_format((float) $prod->price, 0, ',', '.') }}
                                    </span>
                                @endif
                            </div>
                            <div class="text-xs font-mono text-slate-400">
                                {{ $prod->category ?: 'Produk Kampanye' }}
                                @if($prod->sku)
                                    &middot; SKU: {{ $prod->sku }}
                                @endif
                            </div>
                            @if($prod->description)
                                <p class="text-xs text-slate-600 leading-relaxed pt-0.5">{{ $prod->description }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- KOL PARTICIPANTS & PERFORMANCE --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-2xs">
        <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/75 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Daftar KOL & Capaian Konten</h2>
                <p class="text-xs text-slate-500">Ringkasan deal, progres video, metrik H+7, dan skor audit AI per kreator.</p>
            </div>
            <span class="font-mono text-xs text-slate-500">{{ $deals->count() }} KOL</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/50 text-xs font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-4 text-left">KOL</th>
                        <th class="py-3 px-3 text-center">Tahap Deal</th>
                        <th class="py-3 px-3 text-right">Agreed Rate</th>
                        <th class="py-3 px-3 text-center">Konten</th>
                        <th class="py-3 px-3 text-right">Views H+7</th>
                        <th class="py-3 px-3 text-right">ER H+7</th>
                        <th class="py-3 px-4 text-right">Skor AI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($deals as $deal)
                        @php
                            $kol = $deal->kol;
                            $latestContent = $deal->contents->sortByDesc('published_at')->first();
                            $metric = $latestContent?->metrics->sortByDesc('created_at')->first();
                            $eval = $latestContent?->llmEvaluations->sortByDesc('created_at')->first();
                            $hasPublished = $deal->submissions->contains('status', 'published') || $deal->contents->isNotEmpty();
                        @endphp
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="py-3 px-4 text-left">
                                @if($kol)
                                    <a href="{{ route('kols.show', $kol->id) }}" class="font-bold text-slate-900 hover:text-primary hover:underline">
                                        {{ $kol->name }}
                                    </a>
                                    @if($kol->tier)
                                        <div class="text-xs font-mono uppercase text-slate-400">{{ str_replace('_', ' ', $kol->tier) }}</div>
                                    @endif
                                @else
                                    <span class="text-slate-400">KOL tidak tersedia</span>
                                @endif
                            </td>

                            <td class="py-3 px-3 text-center font-mono text-xs uppercase text-slate-700">
                                {{ str_replace('_', ' ', $deal->deal_status ?: 'contacted') }}
                            </td>

                            <td class="py-3 px-3 text-right font-mono font-semibold text-slate-900">
                                {{ $deal->agreed_rate ? 'Rp ' . number_format((float) $deal->agreed_rate, 0, ',', '.') : '—' }}
                            </td>

                            <td class="py-3 px-3 text-center font-mono text-xs">
                                @php
                                    $tasks = $deal->tasks->where('status', '!=', 'cancelled');
                                    $publishedTaskCount = $tasks->whereIn('status', ['published', 'completed'])->count();
                                @endphp
                                @if($tasks->isNotEmpty())
                                    <span class="font-semibold {{ $publishedTaskCount === $tasks->count() ? 'text-emerald-700' : 'text-slate-700' }}">
                                        {{ $publishedTaskCount }}/{{ $tasks->count() }} Task Live
                                    </span>
                                @elseif($hasPublished)
                                    <span class="text-emerald-700 font-semibold">✓ Published</span>
                                @elseif($deal->submissions->isNotEmpty())
                                    <span class="text-slate-700">{{ $deal->submissions->count() }} draft</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                                @if(! $campaign->isLocked())
                                    <div class="mt-1">
                                        <button
                                            type="button"
                                            wire:click="$dispatch('open-task-manager', { dealId: '{{ $deal->id }}' })"
                                            class="text-xs font-sans font-semibold text-indigo-600 hover:underline"
                                        >
                                            Kelola Task
                                        </button>
                                    </div>
                                @endif
                            </td>

                            <td class="py-3 px-3 text-right font-mono text-slate-900">
                                {{ $metric ? number_format((int) $metric->views, 0, ',', '.') : '—' }}
                            </td>

                            <td class="py-3 px-3 text-right font-mono text-slate-700">
                                {{ $metric ? number_format((float) $metric->engagement_rate, 2) . '%' : '—' }}
                            </td>

                            <td class="py-3 px-4 text-right font-mono text-xs">
                                @if($eval)
                                    <span class="font-semibold text-slate-900">Rehire {{ number_format((float) $eval->rehire_score, 0) }}</span>
                                    <span class="text-slate-400">/ Brief {{ number_format((float) $eval->brief_compliance_score, 0) }}</span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                        @foreach($deal->tasks as $task)
                            @php
                                $tContent = $task->contents->sortByDesc('published_at')->first();
                                $tMetric = $tContent?->metrics->sortByDesc('created_at')->first();
                                $tEval = $tContent?->llmEvaluations->sortByDesc('created_at')->first();
                            @endphp
                            <tr class="bg-slate-50/40 text-xs text-slate-600">
                                <td class="py-2 pl-8 pr-4">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-xs font-bold text-slate-500">VT #{{ $task->task_number }}</span>
                                        <span class="font-medium text-slate-800">{{ $task->title }}</span>
                                        <span class="font-mono text-xs uppercase text-slate-400">{{ $task->platform }}</span>
                                    </div>
                                    @if($task->due_date)
                                        <div class="text-xs font-mono text-slate-400">Target: {{ $task->due_date->format('d M Y') }}</div>
                                    @endif
                                </td>
                                <td class="py-2 px-3 text-center">
                                    <span class="inline-block px-2 py-0.5 rounded border text-xs font-semibold {{ $task->statusBadgeClass() }}">
                                        {{ $task->statusLabel() }}
                                    </span>
                                </td>
                                <td class="py-2 px-3 text-right font-mono text-slate-500">
                                    {{ (float) $task->budget > 0 ? 'Rp ' . number_format((float) $task->budget, 0, ',', '.') : '—' }}
                                </td>
                                <td class="py-2 px-3 text-center font-mono text-xs text-slate-500">
                                    {{ $task->contentTypeLabel() }}
                                </td>
                                <td class="py-2 px-3 text-right font-mono">
                                    {{ $tMetric ? number_format((int) $tMetric->views, 0, ',', '.') : '—' }}
                                </td>
                                <td class="py-2 px-3 text-right font-mono">
                                    {{ $tMetric ? number_format((float) $tMetric->engagement_rate, 2) . '%' : '—' }}
                                </td>
                                <td class="py-2 px-4 text-right font-mono text-xs">
                                    @if($tEval)
                                        <span class="font-semibold text-slate-800">Rehire {{ number_format((float) $tEval->rehire_score, 0) }}</span>
                                        <span class="text-slate-400">/ {{ number_format((float) $tEval->brief_compliance_score, 0) }}</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-sm text-slate-400">
                                Belum ada KOL yang ditugaskan pada campaign ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <livewire:campaigns.task-manager-modal />

    {{-- EDIT CAMPAIGN MODAL --}}
    <x-modal wire:model="showEditModal" title="Edit Campaign" class="backdrop-blur-md" box-class="max-w-2xl w-full p-6 rounded-2xl shadow-2xl border border-slate-200/80">
        <form wire:submit="saveCampaign" class="space-y-4 text-sm">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="sm:col-span-2">
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Campaign <span class="text-rose-500">*</span></label>
                    <input type="text" wire:model="editName" class="input input-bordered input-sm w-full text-sm rounded-lg" required />
                    @error('editName') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Status</label>
                    <select wire:model="editStatus" class="select select-bordered select-sm w-full text-sm rounded-lg">
                        <option value="draft">Draft</option>
                        <option value="active">Aktif</option>
                        <option value="completed">Selesai</option>
                        <option value="archived">Arsip</option>
                    </select>
                    @error('editStatus') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Tanggal Mulai</label>
                    <input type="date" wire:model="editStartDate" class="input input-bordered input-sm w-full text-sm font-mono rounded-lg" />
                    @error('editStartDate') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Tanggal Selesai</label>
                    <input type="date" wire:model="editEndDate" class="input input-bordered input-sm w-full text-sm font-mono rounded-lg" />
                    @error('editEndDate') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Plafon Anggaran (Rp) <span class="text-rose-500">*</span></label>
                    <div class="relative">
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 font-bold text-xs">Rp</span>
                        <input
                            type="text"
                            wire:model="editBudget"
                            x-on:input="let v = $event.target.value.replace(/\D/g, ''); $event.target.value = v ? new Intl.NumberFormat('id-ID').format(v) : '';"
                            class="input input-bordered input-sm w-full pl-9 text-sm font-mono font-bold rounded-lg"
                            required
                        />
                    </div>
                    @error('editBudget') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Target Total Views</label>
                    <input
                        type="text"
                        wire:model="editTargetViews"
                        x-on:input="let v = $event.target.value.replace(/\D/g, ''); $event.target.value = v ? new Intl.NumberFormat('id-ID').format(v) : '';"
                        placeholder="mis. 500.000"
                        class="input input-bordered input-sm w-full text-sm font-mono rounded-lg"
                    />
                    @error('editTargetViews') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Target ER (%)</label>
                    <input
                        type="text"
                        wire:model="editTargetEr"
                        placeholder="mis. 3.5"
                        class="input input-bordered input-sm w-full text-sm font-mono rounded-lg"
                    />
                    @error('editTargetEr') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Objective</label>
                <textarea wire:model="editObjective" rows="2" class="textarea textarea-bordered w-full text-sm rounded-lg" placeholder="Tujuan utama campaign..."></textarea>
                @error('editObjective') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Statement of Work (SoW)</label>
                <textarea wire:model="editSow" rows="3" class="textarea textarea-bordered w-full text-sm rounded-lg" placeholder="Arahan deliverable konten KOL..."></textarea>
                @error('editSow') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
            </div>

            @if($allProducts->isNotEmpty())
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Produk Kampanye Terkait</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 max-h-36 overflow-y-auto rounded-xl border border-slate-200 p-2.5 bg-slate-50/50">
                        @foreach($allProducts as $prod)
                            <label class="flex items-center gap-2 px-2 py-1 rounded-lg hover:bg-white cursor-pointer text-sm">
                                <input type="checkbox" value="{{ $prod->id }}" wire:model="editProductIds" class="checkbox checkbox-primary checkbox-xs rounded" />
                                <span class="font-medium text-slate-800 truncate">{{ $prod->name }}</span>
                                @if($prod->category)
                                    <span class="text-xs text-slate-400 font-mono shrink-0">{{ $prod->category }}</span>
                                @endif
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" wire:click="$set('showEditModal', false)" class="btn btn-ghost btn-sm text-sm font-semibold">
                    Batal
                </button>
                <button type="submit" class="btn btn-primary btn-sm text-sm font-bold gap-1.5">
                    <x-icon name="o-check" class="w-4 h-4" />
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </x-modal>
</div>
