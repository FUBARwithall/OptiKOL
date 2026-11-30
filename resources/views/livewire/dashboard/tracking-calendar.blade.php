<div class="border border-slate-200 bg-white rounded-xl overflow-hidden">
    {{-- ROW 1: TITLE & MONTH NAVIGATION --}}
    <div class="px-5 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-semibold text-slate-900">Kalender Tracking Kampanye & H+7</h2>
            <p class="text-xs text-slate-500 mt-0.5">Rentang jadwal kampanye berjalan, konten live, dan tenggat scraping H+7.</p>
        </div>

        <div class="inline-flex items-center gap-3 self-start sm:self-auto text-xs">
            <div class="inline-flex items-center border border-slate-200 divide-x divide-slate-200 bg-white">
                <button
                    type="button"
                    wire:click="previousMonth"
                    class="px-2.5 py-1.5 text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition-colors"
                    title="Bulan sebelumnya"
                >
                    &larr;
                </button>
                <span class="min-w-[136px] px-3 py-1.5 text-center font-mono font-semibold text-slate-900">
                    {{ $monthLabel }}
                </span>
                <button
                    type="button"
                    wire:click="nextMonth"
                    class="px-2.5 py-1.5 text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition-colors"
                    title="Bulan berikutnya"
                >
                    &rarr;
                </button>
            </div>
            <button
                type="button"
                wire:click="goToToday"
                class="font-medium text-slate-600 hover:text-slate-900 underline underline-offset-4 decoration-slate-300 hover:decoration-slate-900 transition-colors"
            >
                Hari Ini
            </button>
        </div>
    </div>

    {{-- ROW 2: UNDERLINE FILTER TABS & DEDICATED COLOR LEGEND --}}
    <div class="px-5 border-b border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-5 text-xs">
            <button
                type="button"
                wire:click="setTypeFilter('all')"
                class="py-2.5 border-b-2 transition-colors {{ $typeFilter === 'all' ? 'border-slate-900 text-slate-900 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-800' }}"
            >
                Semua <span class="font-mono text-[11px] text-slate-400">({{ array_sum($monthCounts) }})</span>
            </button>
            <button
                type="button"
                wire:click="setTypeFilter('campaign')"
                class="py-2.5 border-b-2 transition-colors {{ $typeFilter === 'campaign' ? 'border-slate-900 text-slate-900 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-800' }}"
            >
                Kampanye <span class="font-mono text-[11px] text-slate-400">({{ $monthCounts['campaign'] }})</span>
            </button>
            <button
                type="button"
                wire:click="setTypeFilter('planned')"
                class="py-2.5 border-b-2 transition-colors {{ $typeFilter === 'planned' ? 'border-slate-900 text-slate-900 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-800' }}"
            >
                Target Posting <span class="font-mono text-[11px] text-slate-400">({{ $monthCounts['planned'] ?? 0 }})</span>
            </button>
            <button
                type="button"
                wire:click="setTypeFilter('scrape')"
                class="py-2.5 border-b-2 transition-colors {{ $typeFilter === 'scrape' ? 'border-slate-900 text-slate-900 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-800' }}"
            >
                H+7 Scrape <span class="font-mono text-[11px] text-slate-400">({{ $monthCounts['scrape'] }})</span>
            </button>
            <button
                type="button"
                wire:click="setTypeFilter('published')"
                class="py-2.5 border-b-2 transition-colors {{ $typeFilter === 'published' ? 'border-slate-900 text-slate-900 font-semibold' : 'border-transparent text-slate-500 hover:text-slate-800' }}"
            >
                Konten Live <span class="font-mono text-[11px] text-slate-400">({{ $monthCounts['published'] }})</span>
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 py-2 md:py-0 text-[11px] text-slate-600 font-mono">
            <span class="inline-flex items-center gap-1.5">
                <span class="inline-block w-3 h-2 bg-slate-800"></span> Kampanye Aktif
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="inline-block w-3 h-2 bg-slate-500"></span> Kampanye Selesai
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="inline-block w-3 h-2 bg-slate-200 border border-slate-300"></span> Draft
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="inline-block w-3 h-2 bg-blue-600"></span> Live
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="inline-block w-3 h-2 bg-amber-600"></span> H+7 Pending
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="inline-block w-3 h-2 bg-emerald-600"></span> H+7 Selesai
            </span>
        </div>
    </div>

    {{-- BODY: CALENDAR GRID + SELECTED DATE AGENDA --}}
    <div class="grid grid-cols-1 xl:grid-cols-12 divide-y xl:divide-y-0 xl:divide-x divide-slate-200">
        {{-- 7-COL WEEK-BASED MONTH GRID --}}
        <div class="xl:col-span-8 p-4">
            <div class="grid grid-cols-7 text-center text-[10px] font-mono font-semibold uppercase tracking-wider text-slate-400 pb-2">
                <div>Sen</div>
                <div>Sel</div>
                <div>Rab</div>
                <div>Kam</div>
                <div>Jum</div>
                <div>Sab</div>
                <div>Min</div>
            </div>

            <div class="border border-slate-200 divide-y divide-slate-200">
                @foreach($weeks as $week)
                    @php
                        $barCount = count($week['bars']);
                        // Reserve exact vertical space below date header so spanning bars never collide with point events
                        $laneSpacerPx = $barCount > 0 ? ($barCount * 22 + 4) : 0;
                    @endphp
                    <div class="relative">
                        {{-- BASE 7-DAY CELLS --}}
                        <div class="grid grid-cols-7 divide-x divide-slate-200">
                            @foreach($week['days'] as $day)
                                @php
                                    $cellBg = $day['isSelected']
                                        ? 'bg-slate-100/90 ring-1 ring-inset ring-slate-800'
                                        : ($day['inMonth'] ? 'bg-white hover:bg-slate-50/80' : 'bg-slate-50/70');
                                @endphp
                                <button
                                    type="button"
                                    wire:click="selectDate('{{ $day['date'] }}')"
                                    class="min-w-0 min-h-[108px] p-1.5 text-left flex flex-col items-stretch justify-start overflow-hidden transition-colors {{ $cellBg }}"
                                >
                                    <div class="flex items-center justify-between h-5 shrink-0">
                                        <span class="font-mono text-[11px] leading-none {{ $day['isToday'] ? 'font-bold text-slate-900 underline underline-offset-4 decoration-2 decoration-slate-900' : ($day['inMonth'] ? 'font-medium text-slate-700' : 'text-slate-400') }}">
                                            {{ $day['day'] }}
                                        </span>
                                        @if($day['isToday'])
                                            <span class="text-[9px] font-mono uppercase tracking-wider text-slate-500">Hari ini</span>
                                        @endif
                                    </div>

                                    @if($laneSpacerPx > 0)
                                        <div style="height: {{ $laneSpacerPx }}px;" class="shrink-0"></div>
                                    @endif

                                    @if(! empty($day['events']))
                                        <div class="space-y-1 w-full mt-0.5 min-w-0">
                                            @foreach(array_slice($day['events'], 0, 2) as $ev)
                                                @php
                                                    $boxClass = match(true) {
                                                        $ev['type'] === 'published' => 'bg-blue-600 text-white',
                                                        $ev['type'] === 'scrape' && $ev['tone'] === 'emerald' => 'bg-emerald-600 text-white',
                                                        $ev['type'] === 'scrape' => 'bg-amber-600 text-white',
                                                        default => 'bg-slate-700 text-white',
                                                    };
                                                @endphp
                                                <div class="h-[18px] px-1.5 truncate text-[10px] font-medium leading-[18px] {{ $boxClass }}">
                                                    {{ $ev['short'] }}
                                                </div>
                                            @endforeach

                                            @if(count($day['events']) > 2)
                                                <div class="text-[10px] font-mono text-slate-500 pl-0.5 truncate">
                                                    +{{ count($day['events']) - 2 }} lainnya
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </button>
                            @endforeach
                        </div>

                        {{-- SPANNING CAMPAIGN TIMELINE BARS OVERLAY (Dedicated Slate Palette) --}}
                        @if($barCount > 0)
                            <div class="pointer-events-none absolute inset-x-0 top-[28px] space-y-1">
                                @foreach($week['bars'] as $bar)
                                    @php
                                        $barStyleClass = match($bar['status']) {
                                            'active' => 'bg-slate-800 text-white hover:bg-slate-700',
                                            'completed' => 'bg-slate-500 text-white hover:bg-slate-600',
                                            default => 'bg-slate-200 text-slate-700 hover:bg-slate-300',
                                        };
                                        $edgePadding = ($bar['isStart'] ? 'ml-1 ' : '') . ($bar['isEnd'] ? 'mr-1 ' : '');
                                    @endphp
                                    <div class="grid grid-cols-7">
                                        <button
                                            type="button"
                                            wire:click="selectDate('{{ $bar['focusDate'] }}')"
                                            style="grid-column: {{ $bar['colStart'] }} / span {{ $bar['colSpan'] }};"
                                            class="pointer-events-auto h-[18px] px-2 text-left text-[10px] font-medium leading-[18px] truncate transition-colors {{ $barStyleClass }} {{ $edgePadding }}"
                                            title="{{ $bar['name'] }} ({{ strtoupper($bar['status']) }})"
                                        >
                                            {{ $bar['name'] }}
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        {{-- SELECTED DATE AGENDA PANEL --}}
        <div class="xl:col-span-4 p-5 space-y-5 bg-white">
            <div>
                <div class="flex items-baseline justify-between pb-2.5 border-b border-slate-200">
                    <div>
                        <p class="text-[10px] font-mono uppercase tracking-wider text-slate-400">Agenda Tanggal</p>
                        <h3 class="text-sm font-bold text-slate-900 mt-0.5">{{ $selectedDateLabel }}</h3>
                    </div>
                    <span class="font-mono text-[11px] text-slate-500">{{ count($selectedEvents) }} item</span>
                </div>

                @if(empty($selectedEvents))
                    <div class="py-8 text-center text-xs text-slate-400">
                        Tidak ada jadwal atau kampanye aktif pada tanggal ini.
                    </div>
                @else
                    <div class="divide-y divide-slate-100 max-h-[300px] overflow-y-auto">
                        @foreach($selectedEvents as $ev)
                            @php
                                $toneText = match($ev['tone']) {
                                    'emerald' => 'text-emerald-700',
                                    'amber' => 'text-amber-700',
                                    'blue' => 'text-blue-700',
                                    default => 'text-slate-700',
                                };
                            @endphp
                            <div class="py-3 space-y-1">
                                <div class="text-[10px] font-mono font-semibold {{ $toneText }}">
                                    {{ $ev['glyph'] }} {{ $ev['meta'] }}
                                </div>
                                <div class="text-xs font-semibold text-slate-900 leading-snug">{{ $ev['title'] }}</div>
                                @if(! empty($ev['period']))
                                    <div class="text-[11px] font-mono text-slate-400">{{ $ev['period'] }}</div>
                                @endif
                                <div class="flex items-center gap-3 pt-0.5 text-[11px]">
                                    <a href="{{ $ev['url'] }}" class="font-medium text-slate-700 hover:text-slate-900 underline underline-offset-2 decoration-slate-300">
                                        Buka Detail &rarr;
                                    </a>
                                    @if($ev['external_url'])
                                        <a href="{{ $ev['external_url'] }}" target="_blank" rel="noopener" class="font-medium text-primary hover:underline">
                                            Link Konten &nearr;
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- UPCOMING THIS MONTH --}}
            <div class="pt-3 border-t border-slate-200">
                <p class="text-[10px] font-mono uppercase tracking-wider text-slate-400 pb-2">Jadwal Terdekat Bulan Ini</p>

                @if(empty($upcomingEvents))
                    <p class="text-xs text-slate-400 py-2">Tidak ada agenda mendatang di bulan ini.</p>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach($upcomingEvents as $up)
                            <button
                                type="button"
                                wire:click="selectDate('{{ $up['date'] }}')"
                                class="w-full text-left py-2 hover:bg-slate-50 transition-colors flex items-center justify-between gap-2"
                            >
                                <div class="min-w-0">
                                    <div class="text-xs font-medium text-slate-800 truncate">{{ $up['short'] }}</div>
                                    <div class="text-[10px] font-mono text-slate-400 truncate">{{ $up['meta'] }}</div>
                                </div>
                                <span class="font-mono text-[11px] text-slate-500 shrink-0">{{ $up['date_label'] }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
