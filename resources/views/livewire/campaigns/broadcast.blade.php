<div class="space-y-5">
    @inject('chatService', 'App\Services\KolChatService')

    {{-- HEADER --}}
    <div class="flex flex-col gap-3.5 border-b border-slate-200/80 pb-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">SoW &amp; Broadcast</h1>
            <p class="mt-1 text-sm text-slate-500">
                Susun draf Scope of Work sekali, lalu kirim langsung ke Internal Chat KOL atau buka via WhatsApp Web.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            {{-- Campaign Selector --}}
            <div class="flex items-center gap-2">
                <label for="broadcast-campaign-select" class="text-sm font-semibold text-slate-500">Kampanye</label>
                <select
                    id="broadcast-campaign-select"
                    wire:model.live="campaignId"
                    class="select select-bordered select-sm min-w-[210px] bg-white text-sm font-semibold text-slate-800 focus:border-primary focus:ring-1 focus:ring-primary"
                >
                    <option value="">-- Pilih Kampanye --</option>
                    @foreach($campaigns as $camp)
                        <option value="{{ $camp->id }}">{{ $camp->name }} ({{ ucfirst($camp->status) }})</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    @if(!$campaignId)
        <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50/60 p-12 text-center">
            <x-icon name="o-megaphone" class="mx-auto h-10 w-10 text-slate-300" />
            <h3 class="mt-3 text-sm font-bold text-slate-800">Pilih Kampanye Terlebih Dahulu</h3>
            <p class="mx-auto mt-1 max-w-sm text-sm text-slate-500">
                Pilih kampanye pada menu di atas untuk melihat daftar penerima KOL dan menyusun template Scope of Work.
            </p>
        </div>
    @else
        {{-- COMPACT PROGRESS STRIP --}}
        @php
            $totalCount = $broadcastStats['total'] ?? 0;
            $sentCount = $broadcastStats['sent'] ?? 0;
            $pendingCount = $broadcastStats['pending'] ?? 0;
            $progressPct = $totalCount > 0 ? round(($sentCount / $totalCount) * 100) : 0;
        @endphp
        @if($totalCount > 0)
            <div class="flex flex-col gap-3 rounded-xl border border-slate-200/80 bg-white px-4 py-3 shadow-xs sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-1 items-center gap-4">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-bold text-slate-800">Progres Distribusi SoW</span>
                            <span class="text-sm font-semibold tabular-nums text-emerald-700">{{ $sentCount }}/{{ $totalCount }} KOL</span>
                            <span class="text-xs tabular-nums text-slate-400">({{ $progressPct }}%)</span>
                        </div>
                        <div class="mt-1.5 h-1.5 w-full max-w-xs overflow-hidden rounded-full bg-slate-100">
                            <div
                                class="h-full rounded-full bg-emerald-500 transition-all duration-300"
                                style="width: {{ $progressPct }}%"
                            ></div>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 text-sm">
                    <div class="flex items-center gap-1.5 text-slate-600">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        <span class="tabular-nums font-semibold text-slate-800">{{ $sentCount }}</span>
                        <span class="text-slate-500">Terkirim</span>
                    </div>
                    <div class="flex items-center gap-1.5 text-slate-600">
                        <span class="h-2 w-2 rounded-full bg-slate-300"></span>
                        <span class="tabular-nums font-semibold text-slate-800">{{ $pendingCount }}</span>
                        <span class="text-slate-500">Belum Kirim</span>
                    </div>
                    @if($pendingCount > 0)
                        <button
                            type="button"
                            wire:click="selectPending"
                            class="btn btn-ghost btn-xs rounded-lg border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-700 hover:bg-slate-100 active:scale-[0.97] transition-all"
                        >
                            Pilih Belum Kirim ({{ $pendingCount }})
                        </button>
                    @endif
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-12">
            {{-- LEFT COLUMN: RECIPIENTS TABLE (7 Cols) --}}
            <div class="space-y-3 lg:col-span-7">
                {{-- Filter Bar --}}
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200/80 bg-white px-3 py-2.5 shadow-xs">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <div class="inline-flex flex-wrap rounded-lg bg-slate-100/90 p-0.5 text-sm font-semibold">
                            <button
                                type="button"
                                wire:click="$set('statusFilter', 'all')"
                                class="rounded-md px-2.5 py-1 transition-all tabular-nums {{ $statusFilter === 'all' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800' }}"
                            >
                                Semua ({{ $statusCounts['all'] ?? 0 }})
                            </button>
                            <button
                                type="button"
                                wire:click="$set('statusFilter', 'deal_agreed')"
                                class="rounded-md px-2.5 py-1 transition-all tabular-nums {{ $statusFilter === 'deal_agreed' ? 'bg-white text-emerald-700 shadow-xs' : 'text-slate-500 hover:text-emerald-700' }}"
                            >
                                Deal Agreed ({{ $statusCounts['deal_agreed'] ?? 0 }})
                            </button>
                            <button
                                type="button"
                                wire:click="$set('statusFilter', 'negotiating')"
                                class="rounded-md px-2.5 py-1 transition-all tabular-nums {{ $statusFilter === 'negotiating' ? 'bg-white text-amber-700 shadow-xs' : 'text-slate-500 hover:text-amber-700' }}"
                            >
                                Negosiasi ({{ $statusCounts['negotiating'] ?? 0 }})
                            </button>
                            <button
                                type="button"
                                wire:click="$set('statusFilter', 'contacted')"
                                class="rounded-md px-2.5 py-1 transition-all tabular-nums {{ $statusFilter === 'contacted' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-800' }}"
                            >
                                Contacted ({{ $statusCounts['contacted'] ?? 0 }})
                            </button>
                        </div>
                    </div>

                    <span class="text-xs text-slate-400">
                        Klik nama KOL untuk pratinjau
                    </span>
                </div>

                {{-- Contextual Bulk Action Bar --}}
                @if(!empty($selectedKols))
                    <div class="flex flex-wrap items-center justify-between gap-2.5 rounded-xl border border-primary/20 bg-primary/[0.04] px-3.5 py-2.5">
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex h-6 min-w-[24px] items-center justify-center rounded-md bg-primary px-1.5 text-xs font-bold tabular-nums text-white">
                                {{ count($selectedKols) }}
                            </span>
                            <span class="text-sm font-semibold text-slate-800">KOL terpilih</span>
                            <button
                                type="button"
                                wire:click="clearSelection"
                                class="text-xs font-medium text-slate-500 hover:text-slate-800 underline underline-offset-2"
                            >
                                Batal
                            </button>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                wire:click="sendBulkInternal"
                                wire:loading.attr="disabled"
                                wire:target="sendBulkInternal"
                                class="btn btn-primary btn-xs h-7 gap-1.5 rounded-lg px-3 text-sm font-semibold active:scale-[0.97] transition-all"
                            >
                                <span wire:loading.remove wire:target="sendBulkInternal" class="inline-flex items-center gap-1.5">
                                    <x-icon name="o-chat-bubble-left-ellipsis" class="h-3.5 w-3.5" />
                                    Kirim Chat Internal ({{ count($selectedKols) }})
                                </span>
                                <span wire:loading wire:target="sendBulkInternal" class="inline-flex items-center gap-1.5">
                                    <span class="loading loading-spinner loading-xs"></span>
                                    Mengirim...
                                </span>
                            </button>
                        </div>
                    </div>
                @endif

                {{-- Recipients Table --}}
                <div class="rounded-2xl border border-slate-200/80 bg-white shadow-xs overflow-visible">
                    <div class="overflow-x-auto lg:overflow-visible">
                        <table class="w-full border-collapse text-left">
                            <thead>
                                <tr class="border-b border-slate-200/80 bg-slate-50/80 text-xs font-bold uppercase tracking-wider text-slate-500">
                                    <th class="w-10 rounded-tl-2xl py-3 pl-4 pr-2 text-left">
                                        <input
                                            type="checkbox"
                                            wire:model.live="selectAll"
                                            class="checkbox checkbox-xs rounded border-slate-300 checkbox-primary"
                                        />
                                    </th>
                                    <th class="py-3 px-3 text-left">KOL &amp; Kanal</th>
                                    <th class="py-3 px-2.5 text-center">Deal</th>
                                    <th class="py-3 px-2.5 text-center">SoW</th>
                                    <th class="rounded-tr-2xl py-3 pl-2.5 pr-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-sm">
                                @forelse($deals as $deal)
                                    @php
                                        $kol = $deal->kol;
                                        $hasPhone = !blank($kol->phone);
                                        $renderedMsg = $this->renderTemplate($deal);
                                        $waMeUrl = $hasPhone ? $chatService->whatsappUrl($kol->phone, $renderedMsg) : null;
                                        $isSelected = in_array((string)$deal->id, $selectedKols);
                                        $isPreviewed = $previewDeal && $previewDeal->id === $deal->id;
                                        $initials = strtoupper(mb_substr(trim($kol->name ?? 'K'), 0, 2));
                                        $activeTaskCount = $deal->tasks->where('status', '!=', 'cancelled')->count();
                                    @endphp
                                    <tr class="transition-colors {{ $isSelected ? 'bg-primary/[0.05]' : ($isPreviewed ? 'bg-slate-50/90' : 'hover:bg-slate-50/60') }}">
                                        {{-- Checkbox --}}
                                        <td class="py-3 pl-4 pr-2 align-middle">
                                            <input
                                                type="checkbox"
                                                value="{{ $deal->id }}"
                                                wire:model.live="selectedKols"
                                                class="checkbox checkbox-xs rounded border-slate-300 checkbox-primary"
                                            />
                                        </td>

                                        {{-- KOL & Contact --}}
                                        <td class="py-3 px-3 align-middle">
                                            <button
                                                type="button"
                                                wire:click="$set('previewDealId', '{{ $deal->id }}')"
                                                class="group flex items-center gap-2.5 text-left"
                                            >
                                                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-bold transition-colors {{ $isPreviewed ? 'bg-primary text-white' : 'bg-slate-100 text-slate-600 group-hover:bg-primary/10 group-hover:text-primary' }}">
                                                    {{ $initials }}
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="flex items-center gap-1.5">
                                                        <span class="truncate font-bold text-slate-900 group-hover:text-primary transition-colors">
                                                            {{ $kol->name }}
                                                        </span>
                                                        @if($isPreviewed)
                                                            <span class="rounded bg-primary/10 px-1.5 py-0.5 text-xs font-semibold text-primary">
                                                                Preview
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-slate-400">
                                                        @if($hasPhone)
                                                            <span class="font-mono tabular-nums text-slate-500">{{ $kol->phone }}</span>
                                                        @else
                                                            <span class="text-slate-400">Portal Internal Chat</span>
                                                        @endif
                                                        @if($activeTaskCount > 0)
                                                            <span class="text-slate-300">•</span>
                                                            <span class="tabular-nums text-slate-500">{{ $activeTaskCount }} task</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </button>
                                        </td>

                                        {{-- Deal Status --}}
                                        <td class="py-3 px-2.5 text-center align-middle">
                                            <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold capitalize
                                                {{ $deal->deal_status === 'deal_agreed' ? 'bg-emerald-50 text-emerald-700' :
                                                   ($deal->deal_status === 'negotiating' ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-600') }}">
                                                {{ str_replace('_', ' ', $deal->deal_status) }}
                                            </span>
                                        </td>

                                        {{-- SoW Status --}}
                                        <td class="py-3 px-2.5 text-center align-middle">
                                            @if($deal->sow_sent_at)
                                                <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700">
                                                    <x-icon name="o-check-circle" class="h-3.5 w-3.5 text-emerald-500" />
                                                    Terkirim
                                                </span>
                                                <span class="block text-xs tabular-nums text-slate-400">{{ $deal->sow_sent_at->format('d/m H:i') }}</span>
                                            @else
                                                <span class="inline-flex items-center gap-1 text-xs font-medium text-slate-400">
                                                    <x-icon name="o-clock" class="h-3.5 w-3.5 text-slate-300" />
                                                    Belum
                                                </span>
                                            @endif
                                        </td>

                                        {{-- Actions (Three Dots Dropdown) --}}
                                        <td class="py-3 pl-2.5 pr-4 text-right align-middle whitespace-nowrap">
                                            <div class="dropdown dropdown-end {{ ($loop->count > 3 && $loop->iteration > ($loop->count - 3)) ? 'dropdown-top' : '' }}">
                                                <button
                                                    tabindex="0"
                                                    type="button"
                                                    class="btn btn-ghost btn-square btn-xs text-slate-500 hover:bg-slate-100 hover:text-slate-800"
                                                    title="Menu Aksi"
                                                    aria-label="Aksi untuk {{ $kol->name }}"
                                                >
                                                    <x-icon name="o-ellipsis-vertical" class="h-4 w-4" />
                                                </button>
                                                <ul
                                                    tabindex="0"
                                                    class="dropdown-content menu z-50 w-52 space-y-0.5 rounded-xl border border-slate-200/80 bg-white p-1.5 text-left text-sm font-medium shadow-xl"
                                                >
                                                    <li>
                                                        <button
                                                            type="button"
                                                            wire:click="sendSingleInternal('{{ $deal->id }}')"
                                                            wire:loading.attr="disabled"
                                                            wire:target="sendSingleInternal('{{ $deal->id }}')"
                                                            class="font-semibold text-primary hover:bg-primary/5"
                                                        >
                                                            <x-icon name="o-chat-bubble-left-ellipsis" class="h-3.5 w-3.5 text-primary" />
                                                            Kirim via Internal Chat
                                                        </button>
                                                    </li>

                                                    @if($hasPhone && $waMeUrl)
                                                        <li>
                                                            <a
                                                                href="{{ $waMeUrl }}"
                                                                target="_blank"
                                                                rel="noopener noreferrer"
                                                                wire:click="markAsSent('{{ $deal->id }}')"
                                                                class="text-slate-700 hover:text-emerald-700"
                                                            >
                                                                <x-icon name="o-arrow-top-right-on-square" class="h-3.5 w-3.5 text-emerald-600" />
                                                                Kirim via WA Web
                                                            </a>
                                                        </li>
                                                    @else
                                                        <li class="disabled">
                                                            <span class="cursor-not-allowed text-slate-400">
                                                                <x-icon name="o-arrow-top-right-on-square" class="h-3.5 w-3.5 text-slate-300" />
                                                                <span class="flex flex-col leading-tight">
                                                                    <span>Kirim via WA Web</span>
                                                                    <span class="text-xs font-normal text-slate-400">Nomor HP belum diisi</span>
                                                                </span>
                                                            </span>
                                                        </li>
                                                    @endif

                                                    <li>
                                                        <button
                                                            type="button"
                                                            wire:click="$set('previewDealId', '{{ $deal->id }}')"
                                                            class="text-slate-700 hover:text-primary"
                                                        >
                                                            <x-icon name="o-eye" class="h-3.5 w-3.5 text-slate-500" />
                                                            Pratinjau Pesan
                                                        </button>
                                                    </li>

                                                    <li class="my-1 border-t border-slate-100"></li>

                                                    <li>
                                                        <a
                                                            href="{{ route('messages.index', ['kol' => $deal->kol_id]) }}"
                                                            class="text-slate-700 hover:text-primary"
                                                        >
                                                            <x-icon name="o-chat-bubble-left-right" class="h-3.5 w-3.5 text-slate-500" />
                                                            Buka Pesan KOL
                                                        </a>
                                                    </li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-400">
                                            Tidak ada KOL pada kampanye ini dengan filter status yang dipilih.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- RIGHT COLUMN: TEMPLATE COMPOSER & LIVE PREVIEW (5 Cols, sticky on desktop) --}}
            <div class="space-y-4 lg:sticky lg:top-6 lg:col-span-5">
                {{-- Template Editor Card --}}
                <div
                    x-data="{
                        insertVar(token) {
                            const el = this.$refs.templateInput;
                            if (!el) {
                                $wire.set('templateBody', ($wire.get('templateBody') || '') + ' ' + token);
                                return;
                            }
                            const start = el.selectionStart ?? el.value.length;
                            const end = el.selectionEnd ?? el.value.length;
                            const next = el.value.slice(0, start) + token + el.value.slice(end);
                            el.value = next;
                            $wire.set('templateBody', next);
                            this.$nextTick(() => {
                                el.focus();
                                el.setSelectionRange(start + token.length, start + token.length);
                            });
                        }
                    }"
                    class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs space-y-3"
                >
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Draf Scope of Work</h2>
                            <p class="text-xs text-slate-400">Klik variabel untuk menyisipkan otomatis per KOL</p>
                        </div>
                        <button
                            type="button"
                            wire:click="resetTemplate"
                            class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-medium text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors"
                            title="Kembalikan ke template bawaan"
                        >
                            <x-icon name="o-arrow-path" class="h-3 w-3" />
                            Reset
                        </button>
                    </div>

                    {{-- All 6 Dynamic Variable Chips --}}
                    <div class="flex flex-wrap gap-1.5">
                        @foreach([
                            '{kol_name}' => 'Nama KOL',
                            '{campaign_name}' => 'Kampanye',
                            '{product_names}' => 'Produk',
                            '{agreed_rate}' => 'Fee Deal',
                            '{task_count}' => 'Jml Task',
                            '{tasks_summary}' => 'Daftar Task',
                        ] as $token => $label)
                            <button
                                type="button"
                                x-on:click="insertVar('{{ $token }}')"
                                title="Sisipkan {{ $token }}"
                                class="inline-flex items-center gap-1 rounded-md border border-slate-200/80 bg-slate-50 px-2 py-0.5 text-xs font-medium text-slate-700 hover:border-primary/40 hover:bg-primary/5 hover:text-primary active:scale-[0.97] transition-all"
                            >
                                <span class="text-slate-400">+</span>
                                <span>{{ $label }}</span>
                            </button>
                        @endforeach
                    </div>

                    {{-- Unified Composer Box --}}
                    <div class="rounded-xl border border-slate-200 bg-slate-50/40 transition-all focus-within:border-primary/50 focus-within:bg-white focus-within:ring-2 focus-within:ring-primary/10">
                        <textarea
                            x-ref="templateInput"
                            wire:model.live.debounce.300ms="templateBody"
                            rows="8"
                            class="w-full resize-y border-0 bg-transparent px-3.5 py-3 text-sm leading-relaxed text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-0"
                            placeholder="Tulis draf pesan SoW di sini..."
                        ></textarea>
                        <div class="flex items-center justify-between border-t border-slate-100 px-3.5 py-1.5 text-xs text-slate-400">
                            <span>Mendukung *tebal* untuk WhatsApp</span>
                            <span class="tabular-nums">{{ mb_strlen($templateBody) }} karakter</span>
                        </div>
                    </div>
                </div>

                {{-- Dual-Channel Live Preview Card --}}
                <div
                    x-data="{ previewChannel: 'internal' }"
                    class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs space-y-3"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-slate-900">Pratinjau Pesan</h2>
                            @if($previewDeal)
                                <p class="truncate text-xs text-slate-500">
                                    Untuk <span class="font-semibold text-slate-700">{{ $previewDeal->kol->name }}</span>
                                </p>
                            @endif
                        </div>

                        {{-- Channel Preview Switch --}}
                        <div class="inline-flex rounded-lg bg-slate-100 p-0.5 text-xs font-semibold">
                            <button
                                type="button"
                                x-on:click="previewChannel = 'internal'"
                                :class="previewChannel === 'internal' ? 'bg-white text-primary shadow-xs' : 'text-slate-500 hover:text-slate-700'"
                                class="rounded-md px-2.5 py-1 transition-all"
                            >
                                Internal Chat
                            </button>
                            <button
                                type="button"
                                x-on:click="previewChannel = 'whatsapp'"
                                :class="previewChannel === 'whatsapp' ? 'bg-white text-emerald-700 shadow-xs' : 'text-slate-500 hover:text-slate-700'"
                                class="rounded-md px-2.5 py-1 transition-all"
                            >
                                WhatsApp
                            </button>
                        </div>
                    </div>

                    @if($previewDeal)
                        @php
                            $previewMessage = $this->renderTemplate($previewDeal);
                        @endphp

                        {{-- Internal Chat Preview --}}
                        <div
                            x-show="previewChannel === 'internal'"
                            class="flex min-h-[180px] flex-col justify-end rounded-xl border border-slate-200/80 bg-slate-50/70 p-3.5"
                        >
                            <div class="ml-auto max-w-[92%] space-y-1">
                                <div class="flex items-center justify-end gap-1.5 text-xs text-slate-400">
                                    <span class="rounded bg-primary/10 px-1.5 py-0.5 font-semibold text-primary">SoW Broadcast</span>
                                    @if($currentCampaign)
                                        <span class="truncate max-w-[140px]">{{ $currentCampaign->name }}</span>
                                    @endif
                                </div>
                                <div class="rounded-2xl rounded-br-sm bg-primary px-3.5 py-2.5 text-[12.5px] leading-relaxed text-white shadow-xs whitespace-pre-wrap break-words">{{ $previewMessage }}<div class="mt-1.5 flex items-center justify-end gap-1 text-xs tabular-nums text-white/70"><span>{{ now()->format('H:i') }}</span><span>•</span><span>Terkirim</span></div></div>
                            </div>
                        </div>

                        {{-- WhatsApp Preview --}}
                        <div
                            x-show="previewChannel === 'whatsapp'"
                            x-cloak
                            class="flex min-h-[180px] flex-col justify-end rounded-xl border border-slate-200/70 bg-[#EFEAE2] p-3.5"
                        >
                            <div class="ml-auto max-w-[92%] rounded-xl rounded-tr-none bg-[#DCF8C6] px-3.5 py-2.5 text-[12.5px] leading-relaxed text-slate-900 shadow-xs whitespace-pre-wrap break-words">{{ $previewMessage }}<div class="mt-1 flex items-center justify-end gap-1 text-xs tabular-nums text-slate-500"><span>{{ now()->format('H:i') }}</span><x-icon name="o-check" class="h-3 w-3 text-sky-500" /></div></div>
                        </div>

                        {{-- Quick Footer Action for Previewed KOL --}}
                        <div class="flex items-center justify-between pt-0.5 text-xs">
                            <a
                                href="{{ route('messages.index', ['kol' => $previewDeal->kol_id]) }}"
                                class="inline-flex items-center gap-1 font-medium text-slate-500 hover:text-primary transition-colors"
                            >
                                <x-icon name="o-chat-bubble-left-right" class="h-3.5 w-3.5" />
                                Buka thread di Pesan KOL
                            </a>
                            <button
                                type="button"
                                wire:click="sendSingleInternal('{{ $previewDeal->id }}')"
                                class="font-semibold text-primary hover:underline underline-offset-2"
                            >
                                Kirim ke {{ $previewDeal->kol->name }} →
                            </button>
                        </div>
                    @else
                        <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/50 p-8 text-center text-sm text-slate-400">
                            Tambahkan KOL ke kampanye ini untuk melihat pratinjau pesan secara langsung.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
