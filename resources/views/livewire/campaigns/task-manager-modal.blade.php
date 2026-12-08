<div>
    <x-modal wire:model="showModal" title="Konfigurasi Task Konten (VT)" box-class="max-w-5xl rounded-2xl border border-slate-200/80 shadow-2xl" class="backdrop-blur-sm">
        <div class="space-y-4">
            {{-- Header Info Strip --}}
            <div class="rounded-xl bg-slate-50/90 border border-slate-200/80 px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="space-y-0.5">
                    <div class="text-sm font-bold text-slate-900">
                        {{ $kolName }}
                        <span class="text-slate-300 mx-1">/</span>
                        <span class="text-primary">{{ $campaignName }}</span>
                    </div>
                    <div class="text-xs text-slate-500 font-mono flex flex-wrap items-center gap-2">
                        <span class="uppercase font-semibold text-slate-700">{{ str_replace('_', ' ', $dealStatus) }}</span>
                        @if($campaignStartDate || $campaignEndDate)
                            <span class="text-slate-300">&middot;</span>
                            <span>Periode {{ $campaignStartDate ?? '?' }} s/d {{ $campaignEndDate ?? '?' }}</span>
                        @endif
                    </div>
                </div>

                @php
                    $remainingTaskBudget = $agreedRate - $totalTaskBudget;
                    $remainingCampaignBudget = $remainingBudget - $totalTaskBudget;
                @endphp
                <div class="flex flex-wrap items-center divide-x divide-slate-200 bg-white rounded-lg border border-slate-200/90 px-1 py-1.5 font-mono text-xs shrink-0">
                    <div class="px-3">
                        <div class="text-xs uppercase tracking-wider text-slate-400">Total Budget Task</div>
                        <div class="font-bold text-slate-900 tabular-nums">Rp {{ number_format($totalTaskBudget, 0, ',', '.') }}</div>
                    </div>
                    <div class="px-3" title="Agreed rate deal: Rp {{ number_format($agreedRate, 0, ',', '.') }}">
                        <div class="text-xs uppercase tracking-wider text-slate-400">Sisa Budget Task</div>
                        <div class="font-bold tabular-nums {{ $remainingTaskBudget < 0 ? 'text-rose-600' : 'text-slate-900' }}">
                            Rp {{ number_format($remainingTaskBudget, 0, ',', '.') }}
                        </div>
                    </div>
                    @if($campaignBudget > 0)
                        <div class="px-3" title="Plafon tersedia sebelum deal ini: Rp {{ number_format($remainingBudget, 0, ',', '.') }}">
                            <div class="text-xs uppercase tracking-wider text-slate-400">Sisa Budget Campaign</div>
                            <div class="font-bold tabular-nums {{ $remainingCampaignBudget < 0 ? 'text-rose-600' : 'text-emerald-700' }}">
                                Rp {{ number_format($remainingCampaignBudget, 0, ',', '.') }}
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="rounded-lg border px-3.5 py-2 text-xs flex items-center gap-2 {{ $remainingTaskBudget < 0 ? 'bg-rose-50/80 border-rose-200 text-rose-700' : 'bg-slate-50 border-slate-200/80 text-slate-600' }}">
                <x-icon name="{{ $remainingTaskBudget < 0 ? 'o-exclamation-circle' : 'o-information-circle' }}" class="h-4 w-4 shrink-0 {{ $remainingTaskBudget < 0 ? 'text-rose-500' : 'text-slate-400' }}" />
                <span>
                    @if($remainingTaskBudget < 0)
                        Total budget seluruh task aktif (Rp {{ number_format($totalTaskBudget, 0, ',', '.') }}) melebihi Agreed Rate (Rp {{ number_format($agreedRate, 0, ',', '.') }}). Jumlah agregat budget task harus &le; Agreed Rate.
                    @else
                        Jumlah agregat budget seluruh task aktif harus &le; Agreed Rate deal (Rp {{ number_format($agreedRate, 0, ',', '.') }}).
                    @endif
                </span>
            </div>

            {{-- Toolbar --}}
            @if(! $isCampaignLocked)
                <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="addTaskRow" class="btn btn-outline btn-xs gap-1.5 font-semibold border-slate-300 hover:border-slate-400">
                            <x-icon name="o-plus" class="h-3.5 w-3.5" />
                            Tambah Task (VT)
                        </button>
                        @if($agreedRate > 0)
                            <button type="button" wire:click="splitBudgetEvenly" class="btn btn-ghost btn-xs gap-1.5 font-semibold text-slate-600 hover:text-slate-900">
                                <x-icon name="o-calculator" class="h-3.5 w-3.5" />
                                Bagi Rata (Rp {{ number_format($agreedRate, 0, ',', '.') }})
                            </button>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Task List --}}
            <div class="space-y-3 max-h-[54vh] overflow-y-auto pr-1">
                @foreach($taskRows as $index => $row)
                    <div wire:key="task-row-{{ $index }}" class="rounded-xl border border-slate-200/90 bg-white overflow-hidden shadow-2xs">
                        {{-- Task Header Bar (Number + Link badge on left, Status + Delete on right) --}}
                        <div class="bg-slate-50/80 border-b border-slate-200/70 px-4 py-2 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-slate-900 text-white tracking-wide">
                                    VT #{{ $index + 1 }}
                                </span>
                                @if(! empty($row['has_links']))
                                    <span class="text-xs font-mono font-medium text-blue-700 bg-blue-50 px-2 py-0.5 rounded border border-blue-200/80">
                                        Terhubung ke Draft/Live
                                    </span>
                                @endif
                            </div>

                            <div class="flex items-center gap-2">
                                @php
                                    $rowStatus = $row['status'] ?? 'pending_draft';
                                    $rowMeta = $statusMeta[$rowStatus] ?? $statusMeta['pending_draft'];
                                @endphp
                                <span class="inline-block px-2 py-0.5 rounded border text-xs font-semibold {{ $rowMeta['badge'] }}">
                                    {{ $rowMeta['label'] }}
                                </span>

                                @if(! $isCampaignLocked)
                                    @if($rowStatus === 'cancelled')
                                        <button type="button" wire:click="setRowAdminStatus({{ $index }}, 'pending_draft')" class="btn btn-ghost btn-xs text-xs text-emerald-700 hover:bg-emerald-50">
                                            Aktifkan
                                        </button>
                                    @else
                                        @if($rowStatus === 'published')
                                            <button type="button" wire:click="setRowAdminStatus({{ $index }}, 'completed')" class="btn btn-ghost btn-xs text-xs text-emerald-700 hover:bg-emerald-50">
                                                Tandai Selesai
                                            </button>
                                        @endif
                                        <button type="button" wire:click="setRowAdminStatus({{ $index }}, 'cancelled')" class="btn btn-ghost btn-xs text-xs text-slate-500 hover:text-rose-600 hover:bg-rose-50">
                                            Batalkan
                                        </button>
                                    @endif

                                    <button
                                        type="button"
                                        wire:click="removeTaskRow({{ $index }})"
                                        @disabled(! empty($row['has_links']) || count($taskRows) <= 1)
                                        class="btn btn-ghost btn-xs text-rose-500 hover:bg-rose-50 disabled:text-slate-300 disabled:bg-transparent"
                                        title="{{ ! empty($row['has_links']) ? 'Tidak bisa dihapus karena sudah ada draft/live' : 'Hapus baris task' }}"
                                    >
                                        <x-icon name="o-trash" class="h-3.5 w-3.5" />
                                    </button>
                                @endif
                            </div>
                        </div>

                        {{-- Task Body: 4 Structured Rows --}}
                        <div class="p-3.5 space-y-3 text-sm">
                            {{-- Row 1: Judul Task --}}
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Judul Task *</label>
                                <input
                                    type="text"
                                    wire:model="taskRows.{{ $index }}.title"
                                    class="input input-bordered input-sm w-full text-sm font-medium text-slate-900"
                                    placeholder="Contoh: VT #1 Unboxing Kanzaki"
                                    @disabled($isCampaignLocked)
                                />
                            </div>

                            {{-- Row 2: Platform, Tipe Konten, Target Posting, Budget --}}
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Platform *</label>
                                    @php
                                        $platformLabels = ['tiktok' => 'TikTok', 'instagram' => 'Instagram', 'youtube' => 'YouTube'];
                                        $rowPlatform = strtolower((string) ($row['platform'] ?? 'tiktok'));
                                        $selectablePlatforms = array_values(array_unique(array_merge($availablePlatforms, [$rowPlatform])));
                                    @endphp
                                    <select wire:model.live="taskRows.{{ $index }}.platform" class="select select-bordered select-sm w-full text-sm leading-normal" @disabled($isCampaignLocked)>
                                        @foreach($selectablePlatforms as $pKey)
                                            <option value="{{ $pKey }}">{{ $platformLabels[$pKey] ?? ucfirst($pKey) }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Tipe Konten</label>
                                    <select wire:model="taskRows.{{ $index }}.content_type" class="select select-bordered select-sm w-full text-sm leading-normal" @disabled($isCampaignLocked)>
                                        @foreach(\App\Models\CampaignTask::contentTypesForPlatform($row['platform'] ?? 'tiktok') as $ctKey => $ctLabel)
                                            <option value="{{ $ctKey }}">{{ $ctLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Target Posting</label>
                                    <input
                                        type="date"
                                        wire:model="taskRows.{{ $index }}.due_date"
                                        class="input input-bordered input-sm w-full text-sm font-mono"
                                        @disabled($isCampaignLocked)
                                    />
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Budget</label>
                                    <div class="relative">
                                        <span class="pointer-events-none absolute inset-y-0 left-2.5 flex items-center text-xs font-mono text-slate-400">Rp</span>
                                        <input
                                            type="text"
                                            x-on:input="let v = $event.target.value.replace(/\D/g, ''); $event.target.value = v ? new Intl.NumberFormat('id-ID').format(v) : '';"
                                            wire:model.live.debounce.300ms="taskRows.{{ $index }}.budget"
                                            class="input input-bordered input-sm w-full pl-8 text-sm font-mono font-semibold text-right tabular-nums"
                                            placeholder="0"
                                            @disabled($isCampaignLocked)
                                        />
                                    </div>
                                </div>
                            </div>

                            {{-- Row 3: Konsep Kreatif / Angle --}}
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Konsep Kreatif / Angle</label>
                                <input
                                    type="text"
                                    wire:model="taskRows.{{ $index }}.creative_concept"
                                    class="input input-bordered input-sm w-full text-sm"
                                    placeholder="Mis. POV packing 3 hari 2 malam menggunakan Kanzaki 30L"
                                    @disabled($isCampaignLocked)
                                />
                            </div>

                            {{-- Row 4: Catatan Brief Task --}}
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Catatan Brief Task</label>
                                <textarea
                                    rows="2"
                                    wire:model="taskRows.{{ $index }}.brief_notes"
                                    class="textarea textarea-bordered w-full text-sm leading-relaxed py-2"
                                    placeholder="Tulis instruksi khusus, poin wajib, atau CTA untuk VT ini..."
                                    @disabled($isCampaignLocked)
                                ></textarea>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <x-slot:actions>
            <button type="button" wire:click="$set('showModal', false)" class="btn btn-ghost btn-sm text-sm font-semibold">Tutup</button>
            @if(! $isCampaignLocked)
                <button type="button" wire:click="saveTasks" class="btn btn-primary btn-sm text-sm font-semibold gap-1.5">
                    <x-icon name="o-check" class="h-4 w-4" />
                    Simpan Konfigurasi Task
                </button>
            @endif
        </x-slot:actions>
    </x-modal>
</div>
