<div class="space-y-6">
    {{-- HEADER & ACTIONS --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 text-xs font-mono tracking-wider text-slate-400 uppercase">
                <span>Content Analytics / LLM Audit</span>
                <span>&middot;</span>
                <span class="font-bold text-slate-600">{{ $totalEvaluated }} Konten Diaudit</span>
            </div>
            <h1 class="text-2xl font-black tracking-tight text-slate-900 mt-1">
                LLM Content Audit & Sentiment
            </h1>
            <p class="text-sm sm:text-sm text-slate-500 mt-0.5">
                Evaluasi otomatis pasca-tayang H+7 via AI: analisis sentimen audiens, skor kepatuhan brief, dan rekomendasi rehire KOL.
            </p>
        </div>

        <div class="flex items-center gap-2.5 self-start sm:self-auto">
            <x-button label="Jalankan Audit AI" icon="o-sparkles" class="btn-primary btn-sm font-semibold shadow-xs active:scale-[0.98] transition-transform duration-150 ease-out" wire:click="openTriggerModal" />
        </div>
    </div>

    {{-- KPI METRICS CARDS --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="rounded-xl border border-slate-200/90 bg-white p-3.5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Konten Diaudit</span>
                <div class="h-7 w-7 rounded-lg bg-slate-50 border border-slate-100 flex items-center justify-center text-slate-600">
                    <x-icon name="o-sparkles" class="h-3.5 w-3.5" />
                </div>
            </div>
            <div class="mt-2 font-mono text-2xl font-black text-slate-900">{{ number_format($totalEvaluated) }}</div>
            <p class="mt-0.5 text-xs text-slate-400 font-mono truncate" title="{{ $activeLlmLabel }}">{{ $activeLlmLabel }}</p>
        </div>

        <div class="rounded-xl border border-blue-200/80 bg-blue-50/40 p-3.5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-blue-800">Rata-rata Kepatuhan Brief</span>
                <div class="h-7 w-7 rounded-lg bg-blue-100/80 flex items-center justify-center text-blue-700">
                    <x-icon name="o-clipboard-document-check" class="h-3.5 w-3.5" />
                </div>
            </div>
            <div class="mt-2 font-mono text-2xl font-black text-blue-950">{{ $avgBriefCompliance }}%</div>
            <p class="mt-0.5 text-xs text-blue-700 font-medium">Berdasarkan checkpoint SOW</p>
        </div>

        <div class="rounded-xl border border-emerald-200/80 bg-emerald-50/40 p-3.5 shadow-2xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-800">Rata-rata Skor Rehire</span>
                <div class="h-7 w-7 rounded-lg bg-emerald-100/80 flex items-center justify-center text-emerald-700">
                    <x-icon name="o-arrow-path-rounded-square" class="h-3.5 w-3.5" />
                </div>
            </div>
            <div class="mt-2 font-mono text-2xl font-black text-emerald-950">{{ $avgRehireScore }}/100</div>
            <p class="mt-0.5 text-xs text-emerald-700 font-medium">Rekomendasi kolaborasi ulang</p>
        </div>
    </div>

    {{-- FILTER BAR --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
        <div class="flex flex-col sm:flex-row items-center gap-3">
            <div class="relative w-full sm:flex-1">
                <x-icon name="o-magnifying-glass" class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari KOL, campaign, atau narasi rekomendasi AI..."
                    class="input input-bordered input-sm w-full pl-9 text-sm"
                />
            </div>

            <div class="flex items-center gap-2 w-full sm:w-auto">
                <select wire:model.live="platformFilter" class="select select-bordered select-sm text-sm">
                    <option value="all">Semua Platform</option>
                    <option value="tiktok">TikTok</option>
                    <option value="instagram">Instagram</option>
                    <option value="youtube">YouTube</option>
                </select>
            </div>
        </div>
    </div>

    {{-- DATA TABLE (Mengikuti Standar AGENTS.md: Kiri - Tengah - Kanan) --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white shadow-2xs overflow-visible">
        <div class="overflow-x-auto lg:overflow-visible">
            <table class="table w-full text-sm">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200/80 text-slate-600 font-bold uppercase tracking-wider text-xs">
                        {{-- Kolom Pertama: text-left --}}
                        <th class="py-3.5 px-4 text-left">KOL & Kampanye</th>
                        {{-- Kolom Tengah: text-center --}}
                        <th class="py-3.5 px-3 text-center">Platform & Konten</th>
                        <th class="py-3.5 px-3 text-center">Distribusi Sentimen Audiens</th>
                        <th class="py-3.5 px-3 text-center">Kepatuhan Brief</th>
                        <th class="py-3.5 px-3 text-center">Skor Rehire</th>
                        {{-- Kolom Terakhir: text-right --}}
                        <th class="py-3.5 px-4 text-right">Rincian AI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($evaluations as $eval)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            {{-- KOL & Kampanye (Kiri) --}}
                            <td class="py-3 px-4 text-left">
                                <div class="font-bold text-slate-900 text-sm">
                                    {{ $eval->content?->campaignKol?->kol?->name ?? 'KOL Belum Terdaftar' }}
                                </div>
                                <div class="text-xs text-slate-500 flex flex-wrap items-center gap-1.5 mt-0.5">
                                    <span class="font-medium text-primary">{{ $eval->content?->campaignKol?->campaign?->name ?? 'Non-Campaign' }}</span>
                                    @if($eval->content?->campaignTask)
                                        <span>•</span>
                                        <span class="font-mono font-semibold text-indigo-700">VT #{{ $eval->content->campaignTask->task_number }} · {{ $eval->content->campaignTask->title }}</span>
                                    @endif
                                    <span>•</span>
                                    <span class="font-mono text-slate-400">@ {{ $eval->content?->campaignKol?->kol?->username ?? '-' }}</span>
                                </div>
                            </td>

                            {{-- Platform & Konten (Tengah) --}}
                            <td class="py-3 px-3 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <span class="font-bold uppercase tracking-wider text-xs px-2 py-0.5 rounded {{ $eval->content?->platform === 'tiktok' ? 'bg-black text-white' : ($eval->content?->platform === 'instagram' ? 'bg-gradient-to-r from-purple-500 to-pink-500 text-white' : 'bg-red-600 text-white') }}">
                                        {{ $eval->content?->platform ?? '-' }}
                                    </span>
                                </div>
                                @if($eval->content?->content_url)
                                    <div class="mt-1">
                                        <a href="{{ $eval->content->content_url }}" target="_blank" class="inline-flex items-center gap-1 text-primary hover:underline font-mono text-xs">
                                            <x-icon name="o-link" class="w-3 h-3" />
                                            <span>Lihat Konten</span>
                                        </a>
                                    </div>
                                @endif
                            </td>

                            {{-- Sentimen Visual Bar (Tengah) --}}
                            <td class="py-3 px-3 text-center">
                                @php
                                    $sent = $eval->sentiment_result ?? ['positive' => 0, 'neutral' => 0, 'negative' => 0, 'spam' => 0];
                                @endphp
                                <div class="w-40 mx-auto space-y-1">
                                    <div class="h-2 w-full rounded-full overflow-hidden flex bg-slate-100">
                                        <div style="width: {{ $sent['positive'] ?? 0 }}%" class="bg-emerald-500" title="Positif: {{ $sent['positive'] ?? 0 }}%"></div>
                                        <div style="width: {{ $sent['neutral'] ?? 0 }}%" class="bg-slate-400" title="Netral: {{ $sent['neutral'] ?? 0 }}%"></div>
                                        <div style="width: {{ $sent['negative'] ?? 0 }}%" class="bg-rose-500" title="Negatif: {{ $sent['negative'] ?? 0 }}%"></div>
                                        <div style="width: {{ $sent['spam'] ?? 0 }}%" class="bg-amber-400" title="Spam: {{ $sent['spam'] ?? 0 }}%"></div>
                                    </div>
                                    <div class="flex justify-between text-xs font-mono text-slate-500 px-0.5">
                                        <span class="text-emerald-700 font-bold">{{ $sent['positive'] ?? 0 }}% Positif</span>
                                        <span class="text-rose-600 font-bold">{{ $sent['negative'] ?? 0 }}% Negatif</span>
                                    </div>
                                </div>
                            </td>

                            {{-- Kepatuhan Brief (Tengah) --}}
                            <td class="py-3 px-3 text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-sm font-mono font-bold {{ $eval->brief_compliance_score >= 80 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/80' : 'bg-amber-50 text-amber-700 border border-amber-200/80' }}">
                                    {{ $eval->brief_compliance_score }}%
                                </span>
                            </td>

                            {{-- Skor Rehire (Tengah) --}}
                            <td class="py-3 px-3 text-center">
                                <div class="inline-flex flex-col items-center">
                                    <span class="font-mono text-sm font-black {{ $eval->rehire_score >= 80 ? 'text-emerald-700' : ($eval->rehire_score >= 60 ? 'text-amber-700' : 'text-rose-700') }}">
                                        {{ $eval->rehire_score }}<span class="text-xs text-slate-400 font-normal">/100</span>
                                    </span>
                                    <span class="text-xs uppercase font-bold tracking-wider {{ $eval->rehire_score >= 80 ? 'text-emerald-600' : ($eval->rehire_score >= 60 ? 'text-amber-600' : 'text-rose-600') }}">
                                        {{ $eval->rehire_score >= 80 ? 'Layak Rehire' : ($eval->rehire_score >= 60 ? 'Pertimbangkan' : 'Tidak Disarankan') }}
                                    </span>
                                </div>
                            </td>

                            {{-- Aksi / Rincian AI (Kanan) --}}
                            <td class="py-3 px-4 text-right">
                                <div class="dropdown dropdown-end {{ ($loop->count > 3 && $loop->iteration > ($loop->count - 3)) ? 'dropdown-top' : '' }}">
                                    <button
                                        tabindex="0"
                                        type="button"
                                        class="btn btn-ghost btn-square btn-xs text-slate-500 hover:text-slate-800 hover:bg-slate-100"
                                        title="Menu Aksi"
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
                                                wire:click="openDetail('{{ $eval->id }}')"
                                                class="hover:text-primary text-slate-700"
                                            >
                                                <x-icon name="o-eye" class="w-3.5 h-3.5 text-primary" />
                                                Lihat Rincian Audit
                                            </button>
                                        </li>
                                        @if($eval->content?->content_url)
                                            <li>
                                                <a
                                                    href="{{ $eval->content->content_url }}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="hover:text-primary text-slate-700"
                                                >
                                                    <x-icon name="o-arrow-top-right-on-square" class="w-3.5 h-3.5 text-slate-400" />
                                                    Buka Tautan Konten
                                                </a>
                                            </li>
                                        @endif
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <div class="max-w-xs mx-auto space-y-2">
                                    <div class="h-10 w-10 mx-auto rounded-full bg-purple-50 flex items-center justify-center text-purple-500">
                                        <x-icon name="o-sparkles" class="w-5 h-5" />
                                    </div>
                                    <p class="font-bold text-slate-700">Belum Ada Hasil Audit LLM</p>
                                    <p class="text-sm text-slate-500">Jalankan audit AI pada konten yang telah tayang untuk menganalisis sentimen komentar dan kepatuhan brief.</p>
                                    <div class="pt-2">
                                        <button wire:click="openTriggerModal" class="btn btn-primary btn-xs">Jalankan Audit Sekarang</button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($evaluations->hasPages())
            <div class="p-3 border-t border-slate-100">
                {{ $evaluations->links() }}
            </div>
        @endif
    </div>

    {{-- MODAL DETAIL EVALUASI LLM --}}
    @if($showDetailModal && $activeEvaluation)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-2xl w-full p-6 shadow-2xl space-y-5 animate-in fade-in zoom-in-95 duration-150">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded bg-slate-900 text-white font-mono text-xs font-bold">{{ $activeEvaluation->model_version }}</span>
                            <h3 class="text-base font-black text-slate-900">
                                Rincian Audit: {{ $activeEvaluation->content?->campaignKol?->kol?->name }}
                            </h3>
                        </div>
                        <p class="text-sm text-slate-500 mt-0.5">
                            {{ $activeEvaluation->content?->campaignKol?->campaign?->name }} — Platform {{ strtoupper($activeEvaluation->content?->platform ?? '-') }}
                        </p>
                    </div>
                    <button wire:click="$set('showDetailModal', false)" class="btn btn-xs btn-circle btn-ghost text-slate-400">✕</button>
                </div>

                {{-- Sentimen Breakdown --}}
                <div class="rounded-xl border border-slate-200/90 bg-slate-50/50 p-4 space-y-2">
                    <span class="text-sm font-bold text-slate-800">Analisis Sentimen Komentar Audiens</span>
                    @php $s = $activeEvaluation->sentiment_result ?? []; @endphp
                    <div class="grid grid-cols-4 gap-2 text-center pt-1">
                        <div class="bg-emerald-50 border border-emerald-200/80 rounded-lg p-2">
                            <div class="text-xs font-bold text-emerald-800 uppercase">Positif</div>
                            <div class="font-mono text-lg font-black text-emerald-950">{{ $s['positive'] ?? 0 }}%</div>
                        </div>
                        <div class="bg-slate-100 border border-slate-200 rounded-lg p-2">
                            <div class="text-xs font-bold text-slate-700 uppercase">Netral</div>
                            <div class="font-mono text-lg font-black text-slate-900">{{ $s['neutral'] ?? 0 }}%</div>
                        </div>
                        <div class="bg-rose-50 border border-rose-200/80 rounded-lg p-2">
                            <div class="text-xs font-bold text-rose-800 uppercase">Negatif</div>
                            <div class="font-mono text-lg font-black text-rose-950">{{ $s['negative'] ?? 0 }}%</div>
                        </div>
                        <div class="bg-amber-50 border border-amber-200/80 rounded-lg p-2">
                            <div class="text-xs font-bold text-amber-800 uppercase">Spam/Bot</div>
                            <div class="font-mono text-lg font-black text-amber-950">{{ $s['spam'] ?? 0 }}%</div>
                        </div>
                    </div>
                </div>

                {{-- Checkpoints Kepatuhan Brief --}}
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-bold text-slate-800">Checkpoint Kepatuhan Brief (SOW)</span>
                        <span class="text-sm font-mono font-bold text-primary">{{ $activeEvaluation->brief_compliance_score }}% Terpenuhi</span>
                    </div>

                    <div class="space-y-1.5">
                        @if(is_array($activeEvaluation->brief_compliance_details))
                            @foreach($activeEvaluation->brief_compliance_details as $cp)
                                <div class="p-2.5 rounded-lg border flex items-start gap-2.5 {{ ($cp['passed'] ?? false) ? 'bg-emerald-50/40 border-emerald-200/70' : 'bg-rose-50/40 border-rose-200/70' }}">
                                    <div class="mt-0.5">
                                        @if($cp['passed'] ?? false)
                                            <x-icon name="o-check-circle" class="w-4 h-4 text-emerald-600" />
                                        @else
                                            <x-icon name="o-x-circle" class="w-4 h-4 text-rose-500" />
                                        @endif
                                    </div>
                                    <div class="text-sm">
                                        <div class="font-bold text-slate-900">{{ $cp['criterion'] ?? 'Kriteria' }}</div>
                                        <div class="text-slate-500 text-xs mt-0.5">{{ $cp['notes'] ?? '-' }}</div>
                                    </div>
                                </div>
                            @endforeach
                        @else
                            <div class="p-3 bg-slate-50 rounded-lg text-sm text-slate-500">Tidak ada detail checkpoint.</div>
                        @endif
                    </div>
                </div>

                {{-- Narasi Rekomendasi Rehire --}}
                <div class="rounded-xl border border-purple-200/80 bg-purple-50/30 p-4 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-bold text-purple-900 flex items-center gap-1.5">
                            <x-icon name="o-sparkles" class="w-4 h-4 text-purple-600" />
                            <span>Kesimpulan & Rekomendasi Rehire AI</span>
                        </span>
                        <span class="px-2 py-0.5 rounded bg-slate-900 text-white font-mono text-sm font-bold">{{ $activeEvaluation->rehire_score }}/100</span>
                    </div>
                    <p class="text-sm text-slate-700 leading-relaxed">
                        {{ $activeEvaluation->rehire_narrative ?? 'Belum ada narasi evaluasi tersimpan.' }}
                    </p>
                </div>

                {{-- Sampel Komentar Audiens yang Dianalisis --}}
                @php
                    $commentSamples = $activeEvaluation->content?->metric?->comments_sample ?? [];
                @endphp
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-bold text-slate-800">Sampel Komentar Audiens</span>
                        <span class="text-xs font-mono text-slate-400">{{ count($commentSamples) }} komentar</span>
                    </div>

                    @if(! empty($commentSamples))
                        <div class="rounded-xl border border-slate-200 bg-slate-50/60 divide-y divide-slate-200/70 max-h-44 overflow-y-auto">
                            @foreach($commentSamples as $commentText)
                                <div class="px-3 py-2 text-xs text-slate-700 leading-relaxed">
                                    {{ $commentText }}
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="rounded-xl border border-dashed border-slate-200 p-3 text-xs text-slate-400">
                            Belum ada sampel komentar tersimpan. Jalankan ulang Scrape di H+7 Auto Tracker untuk menarik komentar asli.
                        </div>
                    @endif
                </div>

                <div class="flex justify-end pt-2 border-t border-slate-100">
                    <button wire:click="$set('showDetailModal', false)" class="btn btn-sm btn-ghost text-sm">Tutup</button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL TRIGGER AUDIT BARU --}}
    @if($showTriggerModal)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4 animate-in fade-in zoom-in-95 duration-150">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="text-base font-black text-slate-900">Jalankan Audit AI / LLM</h3>
                    <button wire:click="$set('showTriggerModal', false)" class="btn btn-xs btn-circle btn-ghost text-slate-400">✕</button>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="text-sm font-bold text-slate-700">Pilih Konten yang Telah Tayang</label>
                        <select wire:model.live="triggerContentId" class="select select-bordered select-sm w-full text-sm mt-1">
                            <option value="">-- Pilih Konten --</option>
                            @foreach($eligibleContents as $c)
                                <option value="{{ $c->id }}">
                                    {{ $c->campaignKol?->kol?->name }}@if($c->campaignTask) [VT #{{ $c->campaignTask->task_number }}]@endif ({{ strtoupper($c->platform) }}) — {{ $c->campaignKol?->campaign?->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @if($triggerPreview)
                        <div class="rounded-xl border border-slate-200/90 bg-slate-50/70 p-3.5 space-y-2.5 max-h-60 overflow-y-auto">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-600">Acuan Evaluasi Bot AI</span>
                                <span class="font-mono text-xs font-semibold {{ $triggerPreview['scrape_status'] === 'completed' ? 'text-emerald-700' : 'text-amber-700' }}">
                                    {{ $triggerPreview['scrape_status'] === 'completed' ? 'Scrape Selesai' : 'Scrape: ' . ucfirst($triggerPreview['scrape_status']) }}
                                </span>
                            </div>

                            @if(! empty($triggerPreview['products']))
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @foreach($triggerPreview['products'] as $prodName)
                                        <span class="rounded bg-white border border-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-700">{{ $prodName }}</span>
                                    @endforeach
                                </div>
                            @endif

                            <div class="text-xs text-slate-700 space-y-1">
                                <div class="font-semibold text-slate-500 uppercase tracking-wider">SoW / Brief Acuan:</div>
                                <p class="whitespace-pre-line rounded-lg bg-white border border-slate-200/80 p-2.5 text-xs text-slate-700 leading-relaxed">{{ \Illuminate\Support\Str::limit($triggerPreview['brief'], 400) }}</p>
                            </div>

                            <div class="text-xs text-slate-700 space-y-1">
                                <div class="font-semibold text-slate-500 uppercase tracking-wider">Data Konten Hasil Scrape:</div>
                                <div class="rounded-lg bg-white border border-slate-200/80 p-2.5 space-y-1">
                                    @if($triggerPreview['scraped_title'])
                                        <div><strong class="text-slate-800">Judul:</strong> {{ \Illuminate\Support\Str::limit($triggerPreview['scraped_title'], 120) }}</div>
                                    @endif
                                    @if($triggerPreview['scraped_caption'])
                                        <div><strong class="text-slate-800">Caption:</strong> {{ \Illuminate\Support\Str::limit($triggerPreview['scraped_caption'], 180) }}</div>
                                    @endif
                                    <div class="flex flex-wrap items-center gap-3 pt-1 font-mono text-xs text-slate-500">
                                        <span>{{ number_format($triggerPreview['views']) }} views</span>
                                        <span>&middot;</span>
                                        <span>{{ $triggerPreview['comments_count'] }} sampel komentar</span>
                                        <span>&middot;</span>
                                        <span>{{ $triggerPreview['has_transcript'] ? 'Dengan transkrip' : 'Tanpa transkrip' }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="p-3 bg-purple-50/60 border border-purple-200/60 rounded-xl text-sm text-purple-900 space-y-1">
                        <div class="font-bold flex items-center gap-1">
                            <x-icon name="o-information-circle" class="w-4 h-4 text-purple-600" />
                            <span>Proses Analisis Otomatis</span>
                        </div>
                        <p class="text-xs text-purple-800 leading-normal">
                            Model aktif (<strong>{{ $activeLlmLabel }}</strong>) akan membaca sampel komentar, mencocokkan video terhadap brief, dan menghitung skor kelayakan re-hire.
                        </p>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button wire:click="$set('showTriggerModal', false)" class="btn btn-sm btn-ghost text-sm">Batal</button>
                    <button
                        type="button"
                        wire:click="runLlmAudit('{{ $triggerContentId }}')"
                        wire:loading.attr="disabled"
                        class="btn btn-sm btn-primary text-sm font-bold active:scale-[0.98] transition-transform duration-150 ease-out"
                        @disabled(! $triggerContentId)
                    >
                        <span wire:loading.remove wire:target="runLlmAudit">Mulai Audit Sekarang</span>
                        <span wire:loading wire:target="runLlmAudit">Menganalisis...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
