<div>
    @if($job)
        @php
            $status = $job['status'] ?? 'running';
            $isRunning = $status === 'running';
            $total = (int) ($job['total'] ?? 1);
            $completed = (int) ($job['completed'] ?? 0);
            $progress = $total > 0 ? (int) round(($completed / $total) * 100) : 0;
        @endphp

        <aside
            role="status"
            aria-live="polite"
            @if($isRunning) wire:poll.3s="pollProgress" @endif
            class="fixed bottom-5 right-5 z-50 w-[360px] max-w-[calc(100vw-2.5rem)] overflow-hidden rounded-2xl border bg-white px-4 py-3.5 shadow-xl transition-all duration-300 {{ $isRunning ? 'border-primary/30 ring-4 ring-primary/5' : ($status === 'completed' ? 'border-emerald-300 bg-emerald-50/40 ring-4 ring-emerald-500/5' : ($status === 'cancelled' ? 'border-slate-200 bg-slate-50/40 ring-4 ring-slate-500/5' : 'border-rose-300 bg-rose-50/40 ring-4 ring-rose-500/5')) }}"
        >
            <div class="flex items-center gap-3.5">
                {{-- Status Indicator Icon Container (Consistent 36x36px badge) --}}
                <div class="shrink-0 flex items-center justify-center">
                    @if($isRunning)
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-primary/10 text-primary">
                            <svg class="h-4.5 w-4.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3.5"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
                            </svg>
                        </div>
                    @elseif($status === 'completed')
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600">
                            <x-icon name="o-check-circle" class="h-5 w-5" />
                        </div>
                    @elseif($status === 'cancelled')
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-slate-500">
                            <x-icon name="o-x-circle" class="h-5 w-5" />
                        </div>
                    @else
                        <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-100 text-rose-600">
                            <x-icon name="o-exclamation-triangle" class="h-5 w-5" />
                        </div>
                    @endif
                </div>

                {{-- Toast Content --}}
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-2">
                        <p class="truncate text-xs font-bold leading-none text-slate-900">
                            @if($isRunning)
                                Scraping: {{ $job['kol_name'] ?? 'KOL' }}
                            @elseif($status === 'completed')
                                Scraping Selesai
                            @elseif($status === 'cancelled')
                                Dibatalkan
                            @else
                                Scraping Gagal
                            @endif
                        </p>

                        {{-- Close / Cancel Button ('X') --}}
                        <button
                            type="button"
                            @if($isRunning)
                                wire:click="cancelJob"
                                title="Batalkan scraping"
                                aria-label="Batalkan scraping"
                            @else
                                wire:click="dismiss"
                                title="Tutup notifikasi"
                                aria-label="Tutup notifikasi"
                            @endif
                            class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700"
                        >
                            <x-icon name="o-x-mark" class="h-3.5 w-3.5" />
                        </button>
                    </div>

                    <p class="mt-1.5 truncate text-[11px] leading-none text-slate-600">
                        @if($isRunning)
                            @if($job['is_content'] ?? false)
                                {{ $job['message'] ?? 'Mengambil metrik H+7...' }}
                            @elseif($total > 1)
                                {{ $completed }}/{{ $total }} akun selesai &middot;
                                <span class="font-bold text-slate-800">{{ ucfirst($job['platform'] ?? 'profil') }}</span>
                                (<span class="font-mono font-semibold text-primary">{{ '@' . ($job['username'] ?? '') }}</span>)
                            @else
                                Mengambil data <span class="font-bold text-slate-800">{{ ucfirst($job['platform'] ?? '') }}</span> (<span class="font-mono font-semibold text-primary">{{ '@' . ($job['username'] ?? '') }}</span>)
                            @endif
                        @else
                            {{ $job['message'] ?? '' }}
                        @endif
                    </p>

                    @if($status === 'failed' && !empty($job['failed_social_ids']))
                        <button
                            type="button"
                            wire:click="retryFailed"
                            class="mt-2 inline-flex items-center gap-1 rounded-lg bg-rose-600 px-2.5 py-1 text-[10px] font-bold text-white transition-colors hover:bg-rose-700"
                        >
                            <x-icon name="o-arrow-path" class="h-3 w-3" />
                            Coba lagi
                        </button>
                    @endif
                </div>
            </div>

            {{-- Bottom progress bar --}}
            <div class="absolute bottom-0 inset-x-0 h-1 overflow-hidden bg-slate-100/80">
                @if($isRunning)
                    @if($total > 1)
                        <div class="h-full bg-primary transition-all duration-500" style="width: {{ max(4, $progress) }}%"></div>
                    @else
                        <div class="h-full w-full animate-pulse bg-primary/70"></div>
                    @endif
                @else
                    <div class="h-full w-full {{ $status === 'completed' ? 'bg-emerald-500' : ($status === 'cancelled' ? 'bg-slate-400' : 'bg-rose-500') }}"></div>
                @endif
            </div>
        </aside>
    @endif
</div>
