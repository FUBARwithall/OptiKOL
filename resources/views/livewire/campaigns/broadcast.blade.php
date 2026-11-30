<div class="space-y-6">
    @inject('wahaService', 'App\Services\WahaService')

    {{-- HEADER --}}
    <div class="flex flex-col gap-4 border-b border-slate-200 pb-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center justify-center rounded-lg bg-emerald-50 p-1.5 text-emerald-600">
                    <x-icon name="o-chat-bubble-left-right" class="h-5 w-5" />
                </span>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">SoW & WA Broadcast</h1>
            </div>
            <p class="mt-1 text-xs text-slate-500">
                Penyusunan Scope of Work (SoW) terpadu dan distribusi massal via WhatsApp HTTP API (WAHA) atau direct web chat.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            {{-- WAHA Connection Status Badge --}}
            @if($isWahaConfigured)
                <span class="inline-flex items-center gap-1.5 rounded px-2.5 py-1 text-xs font-mono font-medium text-emerald-700 bg-emerald-50 border border-emerald-200/80">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    WAHA Connected
                </span>
            @else
                <a
                    href="{{ route('settings.index') }}"
                    class="inline-flex items-center gap-1.5 rounded px-2.5 py-1 text-xs font-mono font-medium text-amber-700 bg-amber-50 border border-amber-200/80 hover:bg-amber-100 transition-colors"
                    title="Klik untuk konfigurasi URL & Session WAHA"
                >
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                    WAHA Unconfigured (Web Mode)
                </a>
            @endif

            {{-- Campaign Selector --}}
            <div class="flex items-center gap-2">
                <label class="text-xs font-semibold text-slate-500">Kampanye:</label>
                <select
                    wire:model.live="campaignId"
                    class="select select-bordered select-sm text-xs font-bold text-slate-800 focus:border-primary focus:ring-1 focus:ring-primary min-w-[200px]"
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
        <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/50 p-12 text-center">
            <x-icon name="o-megaphone" class="mx-auto h-10 w-10 text-slate-400" />
            <h3 class="mt-2 text-sm font-bold text-slate-800">Pilih Kampanye</h3>
            <p class="mt-1 text-xs text-slate-500 max-w-sm mx-auto">
                Silakan pilih kampanye untuk melihat daftar KOL penerima dan menyiapkan template Scope of Work.
            </p>
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- LEFT COLUMN: RECIPIENTS TABLE (7 Cols) --}}
            <div class="lg:col-span-7 space-y-4">
                {{-- Filter & Actions Bar --}}
                <div class="flex flex-wrap items-center justify-between gap-2 bg-white p-3 rounded-xl border border-slate-200/80 shadow-xs">
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs font-bold text-slate-700">Filter Status:</span>
                        <div class="inline-flex rounded-lg bg-slate-100 p-0.5 text-xs font-semibold">
                            <button
                                type="button"
                                wire:click="$set('statusFilter', 'all')"
                                class="rounded-md px-2.5 py-1 transition-all {{ $statusFilter === 'all' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-700' }}"
                            >
                                Semua ({{ $deals->count() }})
                            </button>
                            <button
                                type="button"
                                wire:click="$set('statusFilter', 'deal_agreed')"
                                class="rounded-md px-2.5 py-1 transition-all {{ $statusFilter === 'deal_agreed' ? 'bg-white text-emerald-700 shadow-xs' : 'text-slate-500 hover:text-emerald-700' }}"
                            >
                                Deal Agreed
                            </button>
                            <button
                                type="button"
                                wire:click="$set('statusFilter', 'negotiating')"
                                class="rounded-md px-2.5 py-1 transition-all {{ $statusFilter === 'negotiating' ? 'bg-white text-amber-700 shadow-xs' : 'text-slate-500 hover:text-amber-700' }}"
                            >
                                Negosiasi
                            </button>
                            <button
                                type="button"
                                wire:click="$set('statusFilter', 'contacted')"
                                class="rounded-md px-2.5 py-1 transition-all {{ $statusFilter === 'contacted' ? 'bg-white text-slate-900 shadow-xs' : 'text-slate-500 hover:text-slate-700' }}"
                            >
                                Contacted
                            </button>
                        </div>
                    </div>

                    @if(!empty($selectedKols))
                        <button
                            type="button"
                            wire:click="sendBulk"
                            class="btn btn-primary btn-xs gap-1.5 text-xs font-semibold active:scale-[0.98] transition-transform duration-150 ease-out"
                        >
                            <x-icon name="o-paper-airplane" class="h-3.5 w-3.5" />
                            Broadcast ke {{ count($selectedKols) }} KOL
                        </button>
                    @endif
                </div>

                {{-- Table --}}
                <div class="rounded-xl border border-slate-200/80 bg-white overflow-hidden shadow-xs">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-slate-200/80 bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                    <th class="py-3 pl-4 pr-2 text-left">
                                        <input
                                            type="checkbox"
                                            wire:model.live="selectAll"
                                            class="checkbox checkbox-xs rounded border-slate-300 checkbox-primary"
                                        />
                                    </th>
                                    <th class="py-3 px-3 text-left">KOL & Kontak</th>
                                    <th class="py-3 px-3 text-center">Status Deal</th>
                                    <th class="py-3 px-3 text-center">Status SoW</th>
                                    <th class="py-3 pl-3 pr-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs">
                                @forelse($deals as $deal)
                                    @php
                                        $kol = $deal->kol;
                                        $hasPhone = !blank($kol->phone);
                                        $formattedPhone = $wahaService->formatPhone($kol->phone);
                                        $renderedMsg = $this->renderTemplate($deal);
                                        $waMeUrl = $wahaService->generateWaMeLink($kol->phone, $renderedMsg);
                                        $isSelected = in_array((string)$deal->id, $selectedKols);
                                    @endphp
                                    <tr class="hover:bg-slate-50/80 transition-colors {{ $isSelected ? 'bg-primary/5' : '' }}">
                                        {{-- Checkbox --}}
                                        <td class="py-3 pl-4 pr-2 text-left">
                                            <input
                                                type="checkbox"
                                                value="{{ $deal->id }}"
                                                wire:model.live="selectedKols"
                                                class="checkbox checkbox-xs rounded border-slate-300 checkbox-primary"
                                            />
                                        </td>

                                        {{-- KOL & Contact --}}
                                        <td class="py-3 px-3 text-left">
                                            <div class="font-bold text-slate-900">{{ $kol->name }}</div>
                                            <div class="flex items-center gap-1.5 text-[11px] text-slate-400">
                                                @if($hasPhone)
                                                    <span class="font-mono text-slate-600">{{ $kol->phone }}</span>
                                                @else
                                                    <span class="text-rose-500 font-semibold italic">Nomor HP Kosong</span>
                                                @endif
                                            </div>
                                        </td>

                                        {{-- Deal Status --}}
                                        <td class="py-3 px-3 text-center">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-mono font-bold uppercase
                                                {{ $deal->deal_status === 'deal_agreed' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' :
                                                   ($deal->deal_status === 'negotiating' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-slate-100 text-slate-600 border border-slate-200') }}">
                                                {{ str_replace('_', ' ', $deal->deal_status) }}
                                            </span>
                                        </td>

                                        {{-- SoW Status --}}
                                        <td class="py-3 px-3 text-center">
                                            @if($deal->sow_sent_at)
                                                <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-700">
                                                    <x-icon name="o-check-circle" class="h-3.5 w-3.5 text-emerald-600" />
                                                    Terkirim
                                                </span>
                                                <span class="block text-[9px] text-slate-400 font-mono">{{ $deal->sow_sent_at->format('d/m H:i') }}</span>
                                            @else
                                                <span class="inline-flex items-center gap-1 text-[11px] font-medium text-slate-400">
                                                    <x-icon name="o-clock" class="h-3.5 w-3.5 text-slate-300" />
                                                    Belum Kirim
                                                </span>
                                            @endif
                                        </td>

                                        {{-- Actions --}}
                                        <td class="py-3 pl-3 pr-4 text-right">
                                            <div class="flex items-center justify-end gap-1.5">
                                                {{-- Preview Button --}}
                                                <button
                                                    type="button"
                                                    wire:click="$set('previewDealId', '{{ $deal->id }}')"
                                                    title="Pratinjau pesan untuk KOL ini"
                                                    class="btn btn-ghost btn-xs text-slate-500 hover:text-primary px-1.5"
                                                >
                                                    <x-icon name="o-eye" class="h-3.5 w-3.5" />
                                                </button>

                                                @if($hasPhone)
                                                    {{-- Fallback 1-Click WhatsApp Direct --}}
                                                    <a
                                                        href="{{ $waMeUrl }}"
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                        wire:click="markAsSent('{{ $deal->id }}')"
                                                        title="Buka WhatsApp Web langsung"
                                                        class="btn btn-outline btn-xs gap-1 border-slate-200 text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-300 active:scale-[0.98] transition-all"
                                                    >
                                                        <x-icon name="o-arrow-top-right-on-square" class="h-3 w-3" />
                                                        WA Web
                                                    </a>

                                                    {{-- WAHA API Send Button --}}
                                                    @if($isWahaConfigured)
                                                        <button
                                                            type="button"
                                                            wire:click="sendSingle('{{ $deal->id }}')"
                                                            title="Kirim via WAHA API"
                                                            class="btn btn-primary btn-xs gap-1 active:scale-[0.98] transition-transform duration-150 ease-out"
                                                        >
                                                            <x-icon name="o-paper-airplane" class="h-3 w-3" />
                                                            Kirim
                                                        </button>
                                                    @endif
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="p-8 text-center text-xs text-slate-400">
                                            Tidak ada KOL yang terdaftar pada kampanye ini dengan filter yang dipilih.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- RIGHT COLUMN: TEMPLATE COMPOSER & PREVIEW (5 Cols) --}}
            <div class="lg:col-span-5 space-y-4">
                {{-- Template Editor Box --}}
                <div class="rounded-xl border border-slate-200/80 bg-white p-4 shadow-xs space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xs font-bold text-slate-900 tracking-tight">Draf Pesan Scope of Work</h3>
                        <span class="text-[10px] text-slate-400">Variabel dinamis didukung</span>
                    </div>

                    {{-- Insert chips --}}
                    <div class="flex flex-wrap gap-1">
                        <button
                            type="button"
                            x-on:click="$wire.set('templateBody', $wire.get('templateBody') + ' {kol_name}')"
                            class="rounded bg-slate-100 hover:bg-slate-200 px-1.5 py-0.5 text-[10px] font-mono text-slate-700 transition-colors"
                        >
                            + {kol_name}
                        </button>
                        <button
                            type="button"
                            x-on:click="$wire.set('templateBody', $wire.get('templateBody') + ' {campaign_name}')"
                            class="rounded bg-slate-100 hover:bg-slate-200 px-1.5 py-0.5 text-[10px] font-mono text-slate-700 transition-colors"
                        >
                            + {campaign_name}
                        </button>
                        <button
                            type="button"
                            x-on:click="$wire.set('templateBody', $wire.get('templateBody') + ' {product_names}')"
                            class="rounded bg-slate-100 hover:bg-slate-200 px-1.5 py-0.5 text-[10px] font-mono text-slate-700 transition-colors"
                        >
                            + {product_names}
                        </button>
                        <button
                            type="button"
                            x-on:click="$wire.set('templateBody', $wire.get('templateBody') + ' {agreed_rate}')"
                            class="rounded bg-slate-100 hover:bg-slate-200 px-1.5 py-0.5 text-[10px] font-mono text-slate-700 transition-colors"
                        >
                            + {agreed_rate}
                        </button>
                    </div>

                    {{-- Textarea --}}
                    <textarea
                        wire:model.live.debounce.300ms="templateBody"
                        rows="8"
                        class="textarea textarea-bordered w-full text-xs font-mono text-slate-800 leading-relaxed focus:border-primary focus:ring-1 focus:ring-primary"
                        placeholder="Tulis draf pesan SoW di sini..."
                    ></textarea>
                </div>

                {{-- WhatsApp Live Message Preview --}}
                <div class="rounded-xl border border-slate-200/80 bg-slate-100/70 p-4 shadow-xs space-y-2">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                        <div class="flex items-center gap-1.5 text-xs font-bold text-slate-800">
                            <x-icon name="o-device-phone-mobile" class="h-4 w-4 text-emerald-600" />
                            Live Preview WhatsApp
                        </div>
                        @if($previewDeal)
                            <span class="text-[10px] font-semibold text-slate-500">
                                Target: {{ $previewDeal->kol->name }}
                            </span>
                        @endif
                    </div>

                    @if($previewDeal)
                        {{-- WhatsApp Chat Bubble Simulation --}}
                        <div class="p-3 bg-[#EFEAE2] rounded-lg border border-slate-200/60 min-h-[160px] flex flex-col justify-end">
                            <div class="max-w-[90%] bg-[#DCF8C6] text-slate-900 rounded-lg rounded-tr-none p-3 shadow-xs text-xs whitespace-pre-wrap leading-relaxed">
                                {!! nl2br(e($this->renderTemplate($previewDeal))) !!}
                                <div class="mt-1 flex items-center justify-end gap-1 text-[9px] text-slate-400 font-mono">
                                    <span>{{ now()->format('H:i') }}</span>
                                    <x-icon name="o-check" class="h-2.5 w-2.5 text-blue-500" />
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="p-6 text-center text-xs text-slate-400">
                            Pilih atau tambahkan KOL ke kampanye ini untuk melihat simulasi pesan.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
