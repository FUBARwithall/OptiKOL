<div
    x-data="{ mobilePane: '{{ ($selectedKol && ($dealId !== '' || request()->has('kol'))) ? 'chat' : 'list' }}' }"
    class="space-y-2 lg:space-y-2.5"
>
    {{-- COMPACT HEADER --}}
    <div class="flex items-center justify-between gap-2 px-1">
        <div class="flex items-baseline gap-2">
            <h1 class="text-base sm:text-lg font-extrabold tracking-tight text-slate-900">Pesan KOL</h1>
            <span class="font-mono text-sm text-slate-400">{{ $kols->count() }} kreator</span>
        </div>
        <p class="hidden sm:block text-sm text-slate-500">
            Personal chat &amp; room terpisah per campaign.
        </p>
    </div>

    {{-- SPLIT PANE WORKSPACE (Master-Detail on mobile, 3:9 split on desktop) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 rounded-xl border border-slate-200/90 bg-white shadow-xs overflow-hidden h-[calc(100dvh-7.25rem)] lg:h-[calc(100vh-4.5rem)]">
        {{-- LEFT PANE: KOL CONVERSATION LIST --}}
        <div
            :class="mobilePane === 'list' ? 'flex' : 'hidden lg:flex'"
            class="lg:col-span-3 lg:border-r border-slate-200/80 flex-col bg-slate-50/60 min-h-0"
        >
            <div class="p-2.5 border-b border-slate-200/70 bg-white/80 shrink-0">
                <div class="relative">
                    <x-icon name="o-magnifying-glass" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input
                        type="text"
                        wire:model.live.debounce.250ms="search"
                        placeholder="Cari kreator..."
                        class="input input-bordered input-sm w-full pl-9 text-sm bg-slate-50 focus:bg-white rounded-xl border-slate-200/90"
                    />
                </div>
            </div>

            <div class="flex-1 overflow-y-auto p-2 space-y-1">
                @forelse($kols as $k)
                    @php
                        $isActive = $selectedKol && $selectedKol->id === $k->id;
                        $avatarUrl = $k->avatarUrl();
                        $lastMsg = $k->latestMessage;
                        $unread = (int) ($k->unread_count ?? 0);
                    @endphp
                    <button
                        type="button"
                        wire:click="selectKol('{{ $k->id }}')"
                        @click="mobilePane = 'chat'"
                        class="w-full text-left px-3 py-2.5 rounded-xl flex items-center gap-3 transition-all duration-150 ease-out active:scale-[0.99] {{ $isActive ? 'bg-white shadow-2xs ring-1 ring-slate-200/90' : 'hover:bg-white/70' }}"
                    >
                        <div class="relative shrink-0">
                            @if($avatarUrl)
                                <img src="{{ $avatarUrl }}" alt="{{ $k->name }}" class="h-10 w-10 rounded-full object-cover border border-slate-200/80" />
                            @else
                                <div class="h-10 w-10 rounded-full font-mono text-sm font-bold flex items-center justify-center border {{ $isActive ? 'bg-primary/10 text-primary border-primary/20' : 'bg-white text-slate-600 border-slate-200/80' }}">
                                    {{ strtoupper(substr($k->name, 0, 2)) }}
                                </div>
                            @endif
                            @if($unread > 0)
                                <span class="absolute -top-1 -right-1 h-2.5 w-2.5 rounded-full bg-primary ring-2 ring-white"></span>
                            @endif
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-bold truncate {{ $isActive ? 'text-slate-900' : 'text-slate-800' }}">
                                    {{ $k->name }}
                                </span>
                                @if($lastMsg)
                                    <span class="text-xs font-mono tabular-nums {{ $unread > 0 ? 'text-primary font-bold' : 'text-slate-400' }} shrink-0">
                                        {{ $lastMsg->created_at->isToday() ? $lastMsg->created_at->format('H:i') : $lastMsg->created_at->format('d/m') }}
                                    </span>
                                @endif
                            </div>

                            <div class="mt-0.5 flex items-center justify-between gap-2">
                                <p class="text-xs truncate {{ $unread > 0 ? 'text-slate-800 font-semibold' : 'text-slate-500' }}">
                                    @if($lastMsg)
                                        @if($lastMsg->message_type === 'sow_broadcast')
                                            <span class="font-mono text-xs font-semibold text-emerald-700">[SoW]</span>
                                        @endif
                                        {{ \Illuminate\Support\Str::limit(str_replace(["\r", "\n"], ' ', $lastMsg->body), 44) }}
                                    @else
                                        <span class="text-slate-400">Belum ada obrolan</span>
                                    @endif
                                </p>

                                @if($unread > 0)
                                    <span class="inline-flex items-center justify-center min-w-[18px] h-[18px] px-1.5 rounded-full bg-primary text-white text-xs font-mono font-bold tabular-nums shrink-0">
                                        {{ $unread }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </button>
                @empty
                    <div class="p-8 text-center text-sm text-slate-400">
                        Tidak ada kreator ditemukan.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- RIGHT PANE: ACTIVE CONVERSATION --}}
        <div
            :class="mobilePane === 'chat' ? 'flex' : 'hidden lg:flex'"
            class="lg:col-span-9 flex-col bg-white min-h-0"
            wire:poll.5s
        >
            @if(! $selectedKol)
                <div class="flex-1 flex flex-col items-center justify-center p-10 text-center space-y-2">
                    <div class="h-11 w-11 rounded-2xl bg-slate-100 flex items-center justify-center text-slate-400">
                        <x-icon name="o-chat-bubble-left-right" class="w-5 h-5" />
                    </div>
                    <div class="text-sm font-bold text-slate-800">Pilih Kreator</div>
                    <p class="text-sm text-slate-500 max-w-xs">
                        Pilih salah satu KOL di daftar sebelah kiri untuk membuka riwayat pesan atau mengirim brief.
                    </p>
                </div>
            @else
                @php
                    $selectedAvatar = $selectedKol->avatarUrl();
                @endphp

                {{-- Thread Header --}}
                @php
                    $personalUnread = (int) ($roomUnreadCounts['personal'] ?? 0);
                    $otherRoomsUnread = collect($roomUnreadCounts)
                        ->except([$activeRoom])
                        ->sum();
                @endphp
                <div class="px-3 py-2.5 sm:px-4 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 bg-white shrink-0 relative z-20">
                    <div class="flex items-center gap-2.5 sm:gap-3 min-w-0 flex-1">
                        {{-- Mobile Back to KOL List Button --}}
                        <button
                            type="button"
                            @click="mobilePane = 'list'"
                            aria-label="Kembali ke daftar KOL"
                            class="lg:hidden inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 active:scale-95 transition-all"
                        >
                            <x-icon name="o-arrow-left" class="h-4 w-4" />
                        </button>

                        <a
                            href="{{ route('kols.show', $selectedKol->id) }}"
                            title="Buka profil {{ $selectedKol->name }}"
                            class="shrink-0 group"
                        >
                            @if($selectedAvatar)
                                <img src="{{ $selectedAvatar }}" alt="{{ $selectedKol->name }}" class="h-9 w-9 rounded-full object-cover border border-slate-200/80 group-hover:border-primary/40 transition-colors" />
                            @else
                                <div class="h-9 w-9 rounded-full bg-slate-100 text-slate-700 font-mono text-sm font-bold flex items-center justify-center border border-slate-200/80 group-hover:bg-primary/10 group-hover:text-primary group-hover:border-primary/30 transition-colors">
                                    {{ strtoupper(substr($selectedKol->name, 0, 2)) }}
                                </div>
                            @endif
                        </a>

                        <div class="min-w-0 flex-1">
                            <a
                                href="{{ route('kols.show', $selectedKol->id) }}"
                                title="Lihat profil KOL"
                                class="block text-sm font-bold text-slate-900 hover:text-primary truncate transition-colors"
                            >
                                {{ $selectedKol->name }}
                            </a>

                            {{-- Social Media Icons + Portal Status Badge --}}
                            <div class="mt-0.5 flex flex-wrap items-center gap-1.5">
                                @forelse($selectedKol->socials as $soc)
                                    @php
                                        $platform = strtolower((string) $soc->platform);
                                        $handle = '@' . ltrim((string) $soc->username, '@');
                                        $socialUrl = $soc->profile_url ?: null;
                                    @endphp
                                    <div class="relative group/soc inline-flex">
                                        @if($socialUrl)
                                            <a
                                                href="{{ $socialUrl }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                aria-label="{{ ucfirst($platform) }} {{ $handle }}"
                                                class="inline-flex h-5 w-5 sm:h-6 sm:w-6 items-center justify-center rounded-md border border-slate-200/80 bg-slate-50 text-slate-500 hover:border-slate-300 hover:bg-white hover:text-slate-900 transition-colors"
                                            >
                                        @else
                                            <span
                                                aria-label="{{ ucfirst($platform) }} {{ $handle }}"
                                                class="inline-flex h-5 w-5 sm:h-6 sm:w-6 items-center justify-center rounded-md border border-slate-200/80 bg-slate-50 text-slate-500 hover:border-slate-300 hover:bg-white hover:text-slate-900 transition-colors cursor-default"
                                            >
                                        @endif
                                            @if($platform === 'tiktok')
                                                <svg class="h-3 w-3 sm:h-3.5 sm:w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                    <path d="M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-5.2 1.74 2.89 2.89 0 0 1 2.31-4.64 2.93 2.93 0 0 1 .88.13V9.4a6.84 6.84 0 0 0-1-.05A6.33 6.33 0 0 0 5 20.1a6.34 6.34 0 0 0 10.86-4.43v-7a8.16 8.16 0 0 0 4.77 1.52v-3.4a4.85 4.85 0 0 1-1-.1z"/>
                                                </svg>
                                            @elseif($platform === 'instagram')
                                                <svg class="h-3 w-3 sm:h-3.5 sm:w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                    <path d="M7.75 2h8.5A5.75 5.75 0 0 1 22 7.75v8.5A5.75 5.75 0 0 1 16.25 22h-8.5A5.75 5.75 0 0 1 2 16.25v-8.5A5.75 5.75 0 0 1 7.75 2zm0 1.8A3.95 3.95 0 0 0 3.8 7.75v8.5a3.95 3.95 0 0 0 3.95 3.95h8.5a3.95 3.95 0 0 0 3.95-3.95v-8.5a3.95 3.95 0 0 0-3.95-3.95h-8.5zm8.95 1.35a1.1 1.1 0 1 1 0 2.2 1.1 1.1 0 0 1 0-2.2zM12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0 1.8a3.2 3.2 0 1 0 0 6.4 3.2 3.2 0 0 0 0-6.4z"/>
                                                </svg>
                                            @elseif($platform === 'youtube')
                                                <svg class="h-3 w-3 sm:h-3.5 sm:w-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                                    <path d="M23.5 6.19a3.02 3.02 0 0 0-2.12-2.14C19.5 3.5 12 3.5 12 3.5s-7.5 0-9.38.55A3.02 3.02 0 0 0 .5 6.19C0 8.07 0 12 0 12s0 3.93.5 5.81a3.02 3.02 0 0 0 2.12 2.14c1.88.55 9.38.55 9.38.55s7.5 0 9.38-.55a3.02 3.02 0 0 0 2.12-2.14C24 15.93 24 12 24 12s0-3.93-.5-5.81zM9.54 15.57V8.43L15.82 12l-6.28 3.57z"/>
                                                </svg>
                                            @else
                                                <x-icon name="o-globe-alt" class="h-3 w-3 sm:h-3.5 sm:w-3.5" />
                                            @endif
                                        @if($socialUrl)
                                            </a>
                                        @else
                                            </span>
                                        @endif

                                        {{-- Hover Tooltip --}}
                                        <div class="pointer-events-none absolute left-0 top-full mt-1.5 z-40 hidden whitespace-nowrap rounded-lg bg-slate-900 px-2 py-1 text-xs font-medium text-white shadow-lg group-hover/soc:block">
                                            <span class="capitalize text-slate-300">{{ $platform }}</span>
                                            <span class="mx-1 text-slate-500">&middot;</span>
                                            <span class="font-mono">{{ $handle }}</span>
                                        </div>
                                    </div>
                                @empty
                                    <span class="text-xs text-slate-400">Belum ada akun platform</span>
                                @endforelse

                                @if(! $selectedKol->user_id)
                                    <span class="px-1.5 py-0.5 rounded-md bg-amber-50 border border-amber-200/80 text-amber-700 text-xs font-medium shrink-0">
                                        Portal belum aktif
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0 w-full sm:w-auto">
                        @if($waUrl)
                            <a
                                href="{{ $waUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                title="Buka WhatsApp Web"
                                class="btn btn-outline btn-xs h-8 px-2.5 border-slate-200 text-slate-700 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-300 gap-1 rounded-lg active:scale-[0.97] transition-all shrink-0"
                            >
                                <x-icon name="o-arrow-top-right-on-square" class="w-3.5 h-3.5" />
                                <span>WA Web</span>
                            </a>
                        @endif

                        {{-- Searchable Room Selector Dropdown --}}
                        <div
                            wire:key="room-picker-{{ $selectedKol->id }}"
                            x-data="{ open: false, q: '' }"
                            @keydown.escape.window="open = false"
                            class="relative flex-1 sm:flex-initial"
                        >
                            <button
                                type="button"
                                @click="open = !open; if (open) { $nextTick(() => $refs.roomSearch?.focus()) }"
                                class="w-full sm:w-auto inline-flex h-8 items-center justify-between sm:justify-start gap-2 rounded-lg border px-2.5 sm:px-3 text-sm font-semibold transition-all active:scale-[0.98] {{ $activeDeal ? 'border-primary/30 bg-primary/[0.06] text-primary hover:bg-primary/10' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50' }}"
                            >
                                <span class="flex items-center gap-1.5 min-w-0">
                                    @if($activeDeal)
                                        <x-icon name="o-megaphone" class="h-3.5 w-3.5 shrink-0" />
                                        <span class="truncate sm:max-w-[160px]">{{ $activeDeal->campaign?->name ?? 'Campaign' }}</span>
                                    @else
                                        <x-icon name="o-chat-bubble-left" class="h-3.5 w-3.5 shrink-0" />
                                        <span class="truncate">Personal Chat</span>
                                    @endif
                                </span>

                                <span class="flex items-center gap-1.5 shrink-0">
                                    @if($otherRoomsUnread > 0)
                                        <span class="inline-flex h-4 min-w-[16px] items-center justify-center rounded-full bg-primary px-1 text-xs font-mono font-bold tabular-nums text-white">
                                            {{ $otherRoomsUnread }}
                                        </span>
                                    @endif

                                    <x-icon name="o-chevron-down" class="h-3.5 w-3.5 opacity-60 shrink-0 transition-transform" ::class="open ? 'rotate-180' : ''" />
                                </span>
                            </button>

                            <div
                                x-show="open"
                                x-cloak
                                @click.outside="open = false"
                                x-transition.origin.top.right
                                class="absolute right-0 top-full mt-1.5 z-50 w-full sm:w-64 rounded-xl border border-slate-200/90 bg-white p-2 shadow-xl"
                            >
                                {{-- Search Room Input --}}
                                <div class="relative mb-2">
                                    <x-icon name="o-magnifying-glass" class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none" />
                                    <input
                                        x-ref="roomSearch"
                                        x-model="q"
                                        type="text"
                                        placeholder="Cari room..."
                                        class="input input-bordered input-xs h-8 w-full pl-8 text-sm bg-slate-50 focus:bg-white rounded-lg border-slate-200"
                                    />
                                </div>

                                <div class="max-h-60 overflow-y-auto space-y-0.5">
                                    {{-- Personal Chat Option --}}
                                    <button
                                        type="button"
                                        x-show="q.trim() === '' || 'personal chat'.includes(q.toLowerCase().trim())"
                                        wire:click="selectRoom('personal')"
                                        @click="open = false; q = ''"
                                        class="w-full flex items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-left text-sm transition-colors {{ $activeRoom === 'personal' ? 'bg-slate-100 font-bold text-slate-900' : 'text-slate-700 hover:bg-slate-50' }}"
                                    >
                                        <span class="flex items-center gap-2 min-w-0">
                                            <x-icon name="o-chat-bubble-left" class="h-3.5 w-3.5 shrink-0 text-slate-500" />
                                            <span class="truncate">Personal Chat</span>
                                        </span>
                                        <span class="flex items-center gap-1.5 shrink-0">
                                            @if($personalUnread > 0)
                                                <span class="inline-flex h-4 min-w-[16px] items-center justify-center rounded-full bg-primary px-1 text-xs font-mono font-bold tabular-nums text-white">
                                                    {{ $personalUnread }}
                                                </span>
                                            @endif
                                            @if($activeRoom === 'personal')
                                                <x-icon name="o-check" class="h-3.5 w-3.5 text-primary" />
                                            @endif
                                        </span>
                                    </button>

                                    @if($kolDeals->isNotEmpty())
                                        <div class="px-2.5 pt-2 pb-1 text-xs font-mono font-bold uppercase tracking-wider text-slate-400">
                                            Room Campaign ({{ $kolDeals->count() }})
                                        </div>

                                        @foreach($kolDeals as $deal)
                                            @php
                                                $dealName = $deal->campaign?->name ?? 'Campaign';
                                                $dealUnread = (int) ($roomUnreadCounts[$deal->id] ?? 0);
                                                $isDealRoom = $activeRoom === $deal->id;
                                            @endphp
                                            <button
                                                type="button"
                                                x-show="q.trim() === '' || {{ \Illuminate\Support\Js::from(strtolower($dealName)) }}.includes(q.toLowerCase().trim())"
                                                wire:click="selectRoom('{{ $deal->id }}')"
                                                @click="open = false; q = ''"
                                                class="w-full flex items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-left text-sm transition-colors {{ $isDealRoom ? 'bg-primary/10 font-bold text-primary' : 'text-slate-700 hover:bg-slate-50' }}"
                                            >
                                                <span class="flex items-center gap-2 min-w-0">
                                                    <x-icon name="o-megaphone" class="h-3.5 w-3.5 shrink-0 {{ $isDealRoom ? 'text-primary' : 'text-slate-400' }}" />
                                                    <span class="truncate">{{ $dealName }}</span>
                                                </span>
                                                <span class="flex items-center gap-1.5 shrink-0">
                                                    @if($dealUnread > 0)
                                                        <span class="inline-flex h-4 min-w-[16px] items-center justify-center rounded-full bg-primary px-1 text-xs font-mono font-bold tabular-nums text-white">
                                                            {{ $dealUnread }}
                                                        </span>
                                                    @endif
                                                    @if($isDealRoom)
                                                        <x-icon name="o-check" class="h-3.5 w-3.5 text-primary" />
                                                    @endif
                                                </span>
                                            </button>
                                        @endforeach
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Messages Canvas --}}
                <div
                    class="flex-1 overflow-y-auto px-3 py-2.5 sm:px-4 sm:py-3 space-y-2.5 bg-slate-50/40"
                    x-data
                    x-init="$nextTick(() => { $el.scrollTop = $el.scrollHeight })"
                    x-effect="$nextTick(() => { $el.scrollTop = $el.scrollHeight })"
                >
                    @php $lastDate = null; @endphp
                    @forelse($messages as $msg)
                        @php
                            $isTeam = $msg->isFromTeam();
                            $campaignName = $msg->campaignKol?->campaign?->name;
                            $msgDate = $msg->created_at->toDateString();
                            $dateLabel = $msg->created_at->isToday()
                                ? 'Hari ini'
                                : ($msg->created_at->isYesterday() ? 'Kemarin' : $msg->created_at->translatedFormat('d M Y'));
                        @endphp

                        @if($lastDate !== $msgDate)
                            @php $lastDate = $msgDate; @endphp
                            <div class="flex items-center justify-center py-1">
                                <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200/80 text-xs font-mono font-medium text-slate-500 shadow-2xs">
                                    {{ $dateLabel }}
                                </span>
                            </div>
                        @endif

                        <div class="flex flex-col {{ $isTeam ? 'items-end' : 'items-start' }}">
                            {{-- Micro Sender & Context Meta --}}
                            <div class="flex items-center gap-1.5 mb-1 px-1">
                                <span class="text-xs font-semibold text-slate-500">
                                    {{ $msg->sender?->name ?? 'User' }}
                                </span>
                                @if($msg->message_type === 'sow_broadcast')
                                    <span class="px-1.5 py-0.5 rounded-md bg-emerald-50 border border-emerald-200/80 text-xs font-mono font-semibold text-emerald-700">
                                        SoW Broadcast
                                    </span>
                                @endif
                            </div>

                            {{-- Bubble --}}
                            <div class="max-w-[88%] sm:max-w-[70%] rounded-2xl px-3.5 py-2.5 text-sm leading-relaxed {{ $isTeam ? 'bg-primary text-white rounded-tr-sm shadow-2xs' : 'bg-white border border-slate-200/90 text-slate-800 rounded-tl-sm shadow-2xs' }}">
                                <div class="whitespace-pre-line break-words">{{ $msg->body }}</div>
                                <div class="mt-1 flex items-center justify-end gap-1 text-xs font-mono tabular-nums {{ $isTeam ? 'text-white/75' : 'text-slate-400' }}">
                                    <span>{{ $msg->created_at->format('H:i') }}</span>
                                    @if($isTeam)
                                        <span>&middot;</span>
                                        <span>{{ $msg->read_at ? 'Dibaca' : 'Terkirim' }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="h-full flex flex-col items-center justify-center py-14 text-center space-y-2">
                            <div class="h-10 w-10 rounded-2xl bg-white border border-slate-200/80 flex items-center justify-center text-slate-400 shadow-2xs">
                                <x-icon name="o-chat-bubble-oval-left-ellipsis" class="w-5 h-5" />
                            </div>
                            <div class="text-sm font-bold text-slate-700">
                                {{ $activeDeal ? 'Belum ada pesan di room ' . ($activeDeal->campaign?->name ?? 'Campaign') : 'Mulai Personal Chat dengan ' . $selectedKol->name }}
                            </div>
                            <p class="text-xs text-slate-500 max-w-xs">
                                {{ $activeDeal ? 'Diskusikan SoW, brief, dan revisi khusus untuk campaign ini.' : 'Kirim pesan personal, perkenalan, atau diskusi umum sebelum masuk ke campaign.' }}
                            </p>
                        </div>
                    @endforelse
                </div>

                {{-- Unified Composer --}}
                <form wire:submit="sendMessage" class="p-2.5 border-t border-slate-200/80 bg-white shrink-0">
                    <div class="rounded-xl border border-slate-200/90 bg-slate-50/60 focus-within:bg-white focus-within:border-primary/50 focus-within:ring-2 focus-within:ring-primary/10 transition-all">
                        <textarea
                            wire:model="messageBody"
                            rows="2"
                            placeholder="{{ $activeDeal ? 'Tulis pesan di room ' . ($activeDeal->campaign?->name ?? 'Campaign') . '...' : 'Tulis pesan personal untuk ' . $selectedKol->name . '...' }}"
                            x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $wire.sendMessage(); }"
                            class="w-full border-0 bg-transparent px-3 pt-2 pb-1 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-0 resize-none leading-relaxed"
                            required
                        ></textarea>

                        <div class="flex flex-wrap items-center justify-between gap-2 px-2.5 py-1.5 border-t border-slate-200/60">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-xs font-semibold {{ $activeDeal ? 'bg-primary/10 text-primary' : 'bg-slate-200/70 text-slate-700' }}">
                                    {{ $activeDeal ? 'Room: ' . ($activeDeal->campaign?->name ?? 'Campaign') : 'Personal Chat' }}
                                </span>
                                <span class="hidden sm:inline text-xs font-mono text-slate-400">Enter kirim · Shift+Enter baris baru</span>
                            </div>

                            <button
                                type="submit"
                                class="btn btn-primary btn-xs h-8 px-3.5 text-sm font-semibold gap-1.5 rounded-lg active:scale-[0.97] transition-transform duration-150 ease-out"
                            >
                                <x-icon name="o-paper-airplane" class="w-3.5 h-3.5" wire:loading.remove wire:target="sendMessage" />
                                <span wire:loading wire:target="sendMessage" class="loading loading-spinner loading-xs"></span>
                                Kirim
                            </button>
                        </div>
                    </div>
                    @error('messageBody') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                </form>
            @endif
        </div>
    </div>
</div>
