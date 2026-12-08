<div class="space-y-6 max-w-4xl mx-auto">
    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-3 border-b border-slate-200">
        <div>
            <div class="flex items-center gap-2 text-xs font-mono tracking-wider text-slate-400 uppercase">
                <span>System Configuration / API Credentials</span>
                <span>&middot;</span>
                <span class="font-bold text-slate-600">AES-256 Encrypted</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">
                Pengaturan Sistem & Kredensial API
            </h1>
            <p class="text-sm sm:text-sm text-slate-500 mt-0.5">
                Kelola API Token pihak ketiga (Apify Scraper dan AI Provider LLM). Kredensial disimpan langsung di database secara terenkripsi (AES-256).
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <button
                wire:click="saveSettings"
                class="btn btn-sm btn-primary text-sm font-semibold active:scale-[0.98] transition-transform duration-150 ease-out"
            >
                <x-icon name="o-check" class="w-4 h-4" />
                <span>Simpan Kredensial</span>
            </button>
        </div>
    </div>

    {{-- NOTICE BANNER --}}
    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 flex items-start gap-3">
        <div class="p-1 rounded-md bg-white border border-slate-200 text-slate-700 shrink-0">
            <x-icon name="o-shield-check" class="w-4 h-4" />
        </div>
        <div class="text-sm text-slate-600 leading-relaxed">
            <span class="font-bold text-slate-900">Penyimpanan Terenkripsi di Database Server</span>
            <p class="mt-0.5">
                Nilai token disimpan di tabel database dan dienkripsi secara simetris oleh Laravel. File <code class="bg-white px-1 py-0.5 border border-slate-200 rounded font-mono text-xs">.env</code> tidak lagi digunakan sebagai fallback.
            </p>
        </div>
    </div>

    {{-- FORM SECTION: APIFY SCRAPER --}}
    <div class="border border-slate-200 bg-white rounded-xl p-5 space-y-4">
        <div class="flex items-start justify-between gap-4 pb-3 border-b border-slate-100">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-semibold text-slate-900">Apify Scraper API Token</h2>
                    @if(\App\Models\AppSetting::has('apify_api_token'))
                        <span class="text-sm font-mono font-medium text-emerald-600">
                            ✓ Aktif di DB
                        </span>
                    @else
                        <span class="text-sm font-mono font-medium text-slate-400">
                            · Belum diatur
                        </span>
                    @endif
                </div>
                <p class="text-sm text-slate-500 mt-0.5">
                    Digunakan oleh worker otomatis untuk mengambil data follower, views video, dan engagement TikTok, Instagram, serta YouTube.
                </p>
            </div>
            
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button
                    type="button"
                    wire:click="checkApifyActorsHealth"
                    wire:loading.attr="disabled"
                    wire:target="checkApifyActorsHealth"
                    class="btn btn-xs btn-outline border-slate-300 text-slate-700 hover:bg-slate-50 text-sm gap-1.5"
                >
                    <span wire:loading.remove wire:target="checkApifyActorsHealth">Cek Health Actors</span>
                    <span wire:loading wire:target="checkApifyActorsHealth" class="inline-flex items-center gap-1">
                        <span class="loading loading-spinner loading-xs"></span>
                        Cek...
                    </span>
                </button>
                <button
                    type="button"
                    wire:click="testApifyConnection"
                    wire:loading.attr="disabled"
                    wire:target="testApifyConnection"
                    class="btn btn-xs btn-outline btn-primary text-sm gap-1.5"
                >
                    <span wire:loading.remove wire:target="testApifyConnection">Uji Koneksi Token</span>
                    <span wire:loading wire:target="testApifyConnection" class="inline-flex items-center gap-1">
                        <span class="loading loading-spinner loading-xs"></span>
                        Memeriksa...
                    </span>
                </button>
            </div>
        </div>

        <div class="space-y-2">
            <label class="text-sm font-semibold text-slate-700">Token API</label>
            <div class="relative">
                <input
                    type="{{ $showApify ? 'text' : 'password' }}"
                    wire:model="apifyToken"
                    placeholder="apify_api_..."
                    class="input input-bordered input-sm w-full font-mono text-sm pr-20"
                />
                <button
                    type="button"
                    wire:click="$toggle('showApify')"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-xs font-medium text-slate-400 hover:text-slate-700"
                >
                    {{ $showApify ? 'Sembunyikan' : 'Perlihatkan' }}
                </button>
            </div>
            @if($apifyStatus)
                <p class="text-xs font-mono font-medium {{ str_contains($apifyStatus, 'Terkoneksi') ? 'text-emerald-600' : 'text-rose-600' }}">
                    Status: {{ $apifyStatus }}
                </p>
            @endif
        </div>

        {{-- APIFY ACCOUNT INFO SNAPSHOT --}}
        @if($apifyAccount)
            @php
                $usageUsd = $apifyAccount['monthly_usage_usd'] ?? null;
                $maxUsd = $apifyAccount['max_monthly_usage_usd'] ?? null;
                $hasUsageBar = is_numeric($usageUsd) && is_numeric($maxUsd) && (float) $maxUsd > 0;
                $usagePct = $hasUsageBar ? min(100, round(((float) $usageUsd / (float) $maxUsd) * 100, 1)) : 0;
                $remainingUsd = $hasUsageBar ? max(0, (float) $maxUsd - (float) $usageUsd) : null;
                $barColor = $usagePct >= 90 ? 'bg-rose-500' : ($usagePct >= 75 ? 'bg-amber-500' : 'bg-emerald-500');
                $cycleEndLabel = !empty($apifyAccount['cycle_end_at'])
                    ? \Carbon\Carbon::parse($apifyAccount['cycle_end_at'])->translatedFormat('d M Y')
                    : null;
                $checkedAtLabel = !empty($apifyAccount['checked_at'])
                    ? \Carbon\Carbon::parse($apifyAccount['checked_at'])->diffForHumans()
                    : null;
            @endphp
            <div class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3.5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2 min-w-0">
                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700 font-mono text-xs font-bold">
                            {{ strtoupper(substr((string) ($apifyAccount['username'] ?? 'AP'), 0, 2)) }}
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-sm font-bold text-slate-900">{{ '@' . ltrim((string) ($apifyAccount['username'] ?? 'apify'), '@') }}</span>
                                @if(!empty($apifyAccount['plan']))
                                    <span class="rounded-md bg-white border border-slate-200 px-1.5 py-0.5 text-xs font-semibold text-slate-700">
                                        {{ $apifyAccount['plan'] }}
                                    </span>
                                @endif
                            </div>
                            @if(!empty($apifyAccount['email']))
                                <p class="text-xs text-slate-500 truncate">{{ $apifyAccount['email'] }}</p>
                            @endif
                        </div>
                    </div>

                    @if($checkedAtLabel)
                        <span class="text-xs font-mono text-slate-400">
                            Diperiksa {{ $checkedAtLabel }}
                        </span>
                    @endif
                </div>

                @if($hasUsageBar)
                    <div class="space-y-1.5 border-t border-slate-200/70 pt-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="font-medium text-slate-600">Pemakaian Kuota Bulanan</span>
                            <div class="flex items-center gap-2 font-mono tabular-nums">
                                <span class="font-bold text-slate-900">${{ number_format((float) $usageUsd, 2) }} / ${{ number_format((float) $maxUsd, 2) }}</span>
                                <span class="text-slate-400">(Sisa ${{ number_format((float) $remainingUsd, 2) }})</span>
                            </div>
                        </div>
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-200/80">
                            <div class="h-full rounded-full {{ $barColor }} transition-all duration-300" style="width: {{ $usagePct }}%"></div>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-400 font-mono">
                            <span class="tabular-nums">{{ $usagePct }}% terpakai</span>
                            <div class="flex items-center gap-3">
                                @if(isset($apifyAccount['active_jobs'], $apifyAccount['max_jobs']))
                                    <span class="tabular-nums">Job aktif: {{ $apifyAccount['active_jobs'] }}/{{ $apifyAccount['max_jobs'] }}</span>
                                @endif
                                @if($cycleEndLabel)
                                    <span>Reset: {{ $cycleEndLabel }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- APIFY ACTORS HEALTH --}}
        @if(!empty($apifyActorsHealth))
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-semibold text-slate-700">Status Health Apify Actors</span>
                    <span class="text-xs font-mono text-slate-400">Metadata 30 hari terakhir (0 kredit)</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @foreach($apifyActorsHealth as $actor)
                        @php
                            $st = $actor['status'] ?? 'error';
                            $badgeClass = $st === 'healthy'
                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200/80'
                                : ($st === 'degraded'
                                    ? 'bg-amber-50 text-amber-700 border-amber-200/80'
                                    : 'bg-rose-50 text-rose-700 border-rose-200/80');
                            $dotClass = $st === 'healthy'
                                ? 'bg-emerald-500'
                                : ($st === 'degraded' ? 'bg-amber-500' : 'bg-rose-500');
                        @endphp
                        <div class="rounded-xl border border-slate-200/80 bg-white px-3 py-2.5 flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-slate-900 truncate">{{ $actor['label'] }}</div>
                                <div class="text-xs font-mono text-slate-400 truncate">{{ $actor['actor_id'] }}</div>
                                <div class="mt-1 text-xs text-slate-500 tabular-nums">{{ $actor['detail'] }}</div>
                            </div>
                            <span class="inline-flex items-center gap-1 rounded-md border px-1.5 py-0.5 text-xs font-semibold shrink-0 {{ $badgeClass }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $dotClass }}"></span>
                                {{ $actor['status_label'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    {{-- FORM SECTION: MULTI-PROVIDER LLM SWITCHER --}}
    @php
        $currentProviderMeta = $llmProviders[$llmProvider] ?? [];
        $currentModels = $llmAvailableModels[$llmProvider] ?? [];
        $activeMeta = $activeLlmProvider ? ($llmProviders[$activeLlmProvider] ?? null) : null;
    @endphp
    <div class="border border-slate-200 bg-white rounded-xl p-4 sm:p-5 space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2.5 border-b border-slate-100">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-sm font-semibold text-slate-900">AI / LLM Provider & Model</h2>
                    @if($activeMeta && !empty($llmModels[$activeLlmProvider]))
                        <span class="text-sm font-mono font-medium text-emerald-600">
                            ✓ Aktif: {{ $activeMeta['label'] }} · {{ $llmModels[$activeLlmProvider] }}
                        </span>
                    @else
                        <span class="text-sm font-mono font-medium text-slate-400">
                            · Belum ada provider aktif
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 mt-0.5">
                    Pilih provider, isi API key, klik <strong>Ping & Muat Model</strong>, lalu pilih model untuk Rekomendasi KOL & Audit H+7.
                </p>
            </div>
            @if(!empty($llmLastPingedAt[$llmProvider]))
                <span class="text-xs font-mono text-slate-400 shrink-0">
                    Ping: {{ $llmLastPingedAt[$llmProvider] }}
                </span>
            @endif
        </div>

        {{-- Row 1: Provider Dropdown (with Icon) + Model Dropdown --}}
        <div class="grid grid-cols-1 sm:grid-cols-[230px_1fr] gap-3 items-end">
            <div>
                <label class="mb-1 block text-sm font-semibold text-slate-700">Provider AI</label>
                <div class="relative w-full" x-data="{ open: false }" @click.outside="open = false">
                    <button
                        type="button"
                        @click="open = !open"
                        class="btn btn-sm w-full justify-between border border-slate-300 bg-white hover:border-slate-400 text-sm font-semibold text-slate-800 focus:outline-none transition-colors"
                        :class="open ? 'border-primary ring-1 ring-primary/20' : ''"
                    >
                        <span class="flex items-center gap-2 truncate">
                            @if($llmProvider === 'gemini')
                                <svg viewBox="0 0 24 24" class="h-4 w-4 shrink-0" aria-hidden="true">
                                    <path fill="#4285F4" d="M12 2c.4 4.7 4.3 8.6 9 9-4.7.4-8.6 4.3-9 9-.4-4.7-4.3-8.6-9-9 4.7-.4 8.6-4.3 9-9z"/>
                                </svg>
                            @elseif($llmProvider === 'openai')
                                <svg viewBox="0 0 24 24" class="h-4 w-4 shrink-0 text-slate-900 fill-current" aria-hidden="true">
                                    <path d="M22.28 9.82a5.98 5.98 0 0 0-.52-4.91 6.05 6.05 0 0 0-6.51-2.9A6.07 6.07 0 0 0 10.68 0a6.05 6.05 0 0 0-5.77 4.18 5.99 5.99 0 0 0-4 2.9 6.05 6.05 0 0 0 .74 7.1 5.98 5.98 0 0 0 .51 4.91 6.05 6.05 0 0 0 6.52 2.9A5.99 5.99 0 0 0 13.31 24a6.06 6.06 0 0 0 5.77-4.18 5.99 5.99 0 0 0 4-2.9 6.05 6.05 0 0 0-.8-7.1zM13.31 22.4a4.47 4.47 0 0 1-2.88-1.04l.14-.08 4.78-2.76a.79.79 0 0 0 .39-.68v-6.74l2.02 1.17a.07.07 0 0 1 .04.05v5.58a4.5 4.5 0 0 1-4.49 4.5zM3.66 18.27a4.47 4.47 0 0 1-.54-3.01l.14.08 4.78 2.76a.77.77 0 0 0 .78 0l5.84-3.37v2.33a.08.08 0 0 1-.03.06L9.8 19.91a4.5 4.5 0 0 1-6.14-1.64zM2.4 7.9A4.49 4.49 0 0 1 4.74 5.92v5.68a.77.77 0 0 0 .39.67l5.82 3.36-2.02 1.17a.07.07 0 0 1-.07 0L4.04 14.01A4.5 4.5 0 0 1 2.4 7.9zm16.6 3.85-5.84-3.37 2.02-1.16a.08.08 0 0 1 .07 0l4.83 2.79a4.5 4.5 0 0 1-.68 8.12v-5.7a.79.79 0 0 0-.4-.68zm2.01-3.02-.14-.09-4.77-2.78a.78.78 0 0 0-.79 0L9.47 9.23V6.9a.07.07 0 0 1 .03-.06l4.83-2.79a4.5 4.5 0 0 1 6.68 4.68zM8.36 13.3l-2.02-1.16a.08.08 0 0 1-.04-.06V6.5a4.5 4.5 0 0 1 7.38-3.45l-.14.08-4.78 2.76a.79.79 0 0 0-.4.68zm1.1-2.37 2.6-1.5 2.6 1.5v3l-2.6 1.5-2.6-1.5z"/>
                                </svg>
                            @elseif($llmProvider === 'claude')
                                <svg viewBox="0 0 24 24" class="h-4 w-4 shrink-0 text-[#D97757] fill-current" aria-hidden="true">
                                    <path d="M13.83 3h-3.66L4.5 21h3.3l1.15-4h6.1l1.15 4h3.3L13.83 3zm-4.08 11L12 6.2 14.25 14h-4.5z"/>
                                </svg>
                            @else
                                <svg viewBox="0 0 24 24" class="h-4 w-4 shrink-0 text-slate-900 fill-current" aria-hidden="true">
                                    <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
                                </svg>
                            @endif
                            <span class="truncate">{{ $currentProviderMeta['label'] ?? ucfirst($llmProvider) }}</span>
                        </span>
                        <x-icon name="o-chevron-down" class="h-3.5 w-3.5 text-slate-400 shrink-0 transition-transform duration-150" x-bind:class="open ? 'rotate-180 text-primary' : ''" />
                    </button>

                    <div
                        x-show="open"
                        x-cloak
                        class="absolute left-0 top-full z-30 mt-1 w-full rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg space-y-0.5"
                    >
                        @foreach($llmProviders as $key => $meta)
                            @php
                                $isSelectedTab = $llmProvider === $key;
                                $hasKey = !empty(trim((string) ($llmKeys[$key] ?? '')));
                                $isLiveActive = $activeLlmProvider === $key && !empty($llmModels[$key]);
                            @endphp
                            <button
                                type="button"
                                wire:click="switchLlmProvider('{{ $key }}')"
                                @click="open = false"
                                class="w-full flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg text-sm font-semibold transition-colors {{ $isSelectedTab ? 'bg-primary/5 text-primary' : 'text-slate-700 hover:bg-slate-50' }}"
                            >
                                <span class="flex items-center gap-2 min-w-0">
                                    @if($key === 'gemini')
                                        <svg viewBox="0 0 24 24" class="h-4 w-4 shrink-0" aria-hidden="true">
                                            <path fill="#4285F4" d="M12 2c.4 4.7 4.3 8.6 9 9-4.7.4-8.6 4.3-9 9-.4-4.7-4.3-8.6-9-9 4.7-.4 8.6-4.3 9-9z"/>
                                        </svg>
                                    @elseif($key === 'openai')
                                        <svg viewBox="0 0 24 24" class="h-4 w-4 shrink-0 text-slate-900 fill-current" aria-hidden="true">
                                            <path d="M22.28 9.82a5.98 5.98 0 0 0-.52-4.91 6.05 6.05 0 0 0-6.51-2.9A6.07 6.07 0 0 0 10.68 0a6.05 6.05 0 0 0-5.77 4.18 5.99 5.99 0 0 0-4 2.9 6.05 6.05 0 0 0 .74 7.1 5.98 5.98 0 0 0 .51 4.91 6.05 6.05 0 0 0 6.52 2.9A5.99 5.99 0 0 0 13.31 24a6.06 6.06 0 0 0 5.77-4.18 5.99 5.99 0 0 0 4-2.9 6.05 6.05 0 0 0-.8-7.1zM13.31 22.4a4.47 4.47 0 0 1-2.88-1.04l.14-.08 4.78-2.76a.79.79 0 0 0 .39-.68v-6.74l2.02 1.17a.07.07 0 0 1 .04.05v5.58a4.5 4.5 0 0 1-4.49 4.5zM3.66 18.27a4.47 4.47 0 0 1-.54-3.01l.14.08 4.78 2.76a.77.77 0 0 0 .78 0l5.84-3.37v2.33a.08.08 0 0 1-.03.06L9.8 19.91a4.5 4.5 0 0 1-6.14-1.64zM2.4 7.9A4.49 4.49 0 0 1 4.74 5.92v5.68a.77.77 0 0 0 .39.67l5.82 3.36-2.02 1.17a.07.07 0 0 1-.07 0L4.04 14.01A4.5 4.5 0 0 1 2.4 7.9zm16.6 3.85-5.84-3.37 2.02-1.16a.08.08 0 0 1 .07 0l4.83 2.79a4.5 4.5 0 0 1-.68 8.12v-5.7a.79.79 0 0 0-.4-.68zm2.01-3.02-.14-.09-4.77-2.78a.78.78 0 0 0-.79 0L9.47 9.23V6.9a.07.07 0 0 1 .03-.06l4.83-2.79a4.5 4.5 0 0 1 6.68 4.68zM8.36 13.3l-2.02-1.16a.08.08 0 0 1-.04-.06V6.5a4.5 4.5 0 0 1 7.38-3.45l-.14.08-4.78 2.76a.79.79 0 0 0-.4.68zm1.1-2.37 2.6-1.5 2.6 1.5v3l-2.6 1.5-2.6-1.5z"/>
                                        </svg>
                                    @elseif($key === 'claude')
                                        <svg viewBox="0 0 24 24" class="h-4 w-4 shrink-0 text-[#D97757] fill-current" aria-hidden="true">
                                            <path d="M13.83 3h-3.66L4.5 21h3.3l1.15-4h6.1l1.15 4h3.3L13.83 3zm-4.08 11L12 6.2 14.25 14h-4.5z"/>
                                        </svg>
                                    @else
                                        <svg viewBox="0 0 24 24" class="h-4 w-4 shrink-0 text-slate-900 fill-current" aria-hidden="true">
                                            <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
                                        </svg>
                                    @endif
                                    <span class="truncate">{{ $meta['label'] }}</span>
                                </span>
                                @if($isLiveActive)
                                    <span class="text-xs font-mono text-emerald-600 shrink-0">Aktif</span>
                                @elseif($hasKey)
                                    <span class="text-xs font-mono text-slate-400 shrink-0">Tersimpan</span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <div>
                <label class="mb-1 block text-sm font-semibold text-slate-700">
                    Model ({{ $currentProviderMeta['label'] ?? ucfirst($llmProvider) }})
                </label>
                <select
                    wire:model="llmModels.{{ $llmProvider }}"
                    class="select select-bordered select-sm w-full font-mono text-sm"
                    @disabled(empty($currentModels))
                >
                    <option value="">
                        {{ empty($currentModels) ? '-- Klik "Ping & Muat Model" dahulu --' : '-- Pilih Model yang Tersedia --' }}
                    </option>
                    @foreach($currentModels as $m)
                        <option value="{{ $m['id'] }}">{{ $m['name'] }}</option>
                    @endforeach
                </select>
                @error('llmModel') <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p> @enderror
            </div>
        </div>

        {{-- Row 2: API Key + Ping Button --}}
        <div class="space-y-1.5">
            <label class="block text-sm font-semibold text-slate-700">
                API Key {{ $currentProviderMeta['label'] ?? ucfirst($llmProvider) }}
            </label>

            <div class="flex flex-col sm:flex-row gap-2">
                <div class="relative flex-1">
                    <input
                        type="{{ $showLlmKey ? 'text' : 'password' }}"
                        wire:model="llmKeys.{{ $llmProvider }}"
                        placeholder="{{ $currentProviderMeta['placeholder'] ?? 'API Key...' }}"
                        class="input input-bordered input-sm w-full font-mono text-sm pr-24"
                    />
                    <button
                        type="button"
                        wire:click="$toggle('showLlmKey')"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-xs font-medium text-slate-400 hover:text-slate-700"
                    >
                        {{ $showLlmKey ? 'Sembunyikan' : 'Perlihatkan' }}
                    </button>
                </div>

                <button
                    type="button"
                    wire:click="pingLlmConnection"
                    wire:loading.attr="disabled"
                    wire:target="pingLlmConnection"
                    class="btn btn-outline btn-sm text-sm font-semibold shrink-0 gap-1.5"
                >
                    <span wire:loading wire:target="pingLlmConnection" class="loading loading-spinner loading-xs"></span>
                    <x-icon name="o-signal" class="w-3.5 h-3.5" wire:loading.remove wire:target="pingLlmConnection" />
                    Ping & Muat Model
                </button>
            </div>

            @if($llmStatus)
                <p class="text-xs font-mono font-medium {{ str_starts_with($llmStatus, 'Terkoneksi') ? 'text-emerald-600' : 'text-rose-600' }}">
                    Status: {{ $llmStatus }}
                </p>
            @endif
        </div>
    </div>

    {{-- SUBMIT BOTTOM BAR --}}
    <div class="flex items-center justify-end gap-3 pt-2">
        <button
            type="button"
            wire:click="saveSettings"
            class="btn btn-sm btn-primary text-sm font-semibold active:scale-[0.98] transition-transform duration-150 ease-out"
        >
            Simpan Semua Perubahan
        </button>
    </div>
</div>
