<div class="space-y-2.5">
    {{-- COMPACT HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 px-1">
        <div class="flex items-baseline gap-2">
            <h1 class="text-lg font-extrabold tracking-tight text-slate-900">Pesan Tim Brand</h1>
            @if($teamParticipants->isNotEmpty())
                <span class="font-mono text-sm text-slate-400">{{ $teamParticipants->count() }} anggota tim</span>
            @endif
        </div>
        <p class="text-sm text-slate-500">
            Diskusi SoW, pengiriman produk, dan revisi video bersama tim KOL Specialist.
        </p>
    </div>

    @if(! $kol)
        <div class="rounded-2xl border border-amber-200/90 bg-amber-50/70 p-8 text-center space-y-2">
            <x-icon name="o-exclamation-triangle" class="w-7 h-7 text-amber-600 mx-auto" />
            <div class="text-sm font-bold text-amber-900">Profil Kreator Belum Tertaut</div>
            <p class="text-sm text-amber-800 max-w-md mx-auto">
                Akun portal Anda belum dihubungkan dengan profil KOL di database. Silakan hubungi admin untuk aktivasi.
            </p>
        </div>
    @else
        {{-- SPLIT-PANE PORTAL WORKSPACE --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 rounded-xl border border-slate-200/90 bg-white shadow-xs overflow-hidden min-h-[600px] lg:h-[calc(100vh-4.5rem)]">
            {{-- LEFT PANE: CAMPAIGN CHANNELS & TEAM DIRECTORY --}}
            <div class="lg:col-span-3 border-b lg:border-b-0 lg:border-r border-slate-200/80 flex flex-col bg-slate-50/60 min-h-0">
                <div class="px-4 py-3 border-b border-slate-200/70 bg-white/80">
                    <div class="text-sm font-bold text-slate-900">Ruang Obrolan</div>
                    <p class="text-xs text-slate-500 mt-0.5">Personal chat dan room terpisah per campaign.</p>
                </div>

                <div class="flex-1 overflow-y-auto p-2 space-y-1 max-h-72 lg:max-h-none">
                    {{-- Personal Chat Room --}}
                    @php
                        $personalUnread = (int) ($roomUnreadCounts['personal'] ?? 0);
                        $isPersonalActive = $activeRoom === 'personal';
                    @endphp
                    <button
                        type="button"
                        wire:click="selectRoom('personal')"
                        class="w-full text-left px-3 py-2.5 rounded-xl flex items-start gap-3 transition-all duration-150 ease-out active:scale-[0.99] {{ $isPersonalActive ? 'bg-white shadow-2xs ring-1 ring-slate-200/90' : 'hover:bg-white/70' }}"
                    >
                        <div class="relative shrink-0">
                            <div class="h-9 w-9 rounded-xl flex items-center justify-center border {{ $isPersonalActive ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200/80' }}">
                                <x-icon name="o-chat-bubble-left" class="w-4 h-4" />
                            </div>
                            @if($personalUnread > 0)
                                <span class="absolute -top-1 -right-1 h-2.5 w-2.5 rounded-full bg-primary ring-2 ring-white"></span>
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-bold text-slate-900 truncate">Personal Chat</span>
                                @if($personalLastMsg)
                                    <span class="text-xs font-mono tabular-nums {{ $personalUnread > 0 ? 'text-primary font-bold' : 'text-slate-400' }} shrink-0">
                                        {{ $personalLastMsg->created_at->isToday() ? $personalLastMsg->created_at->format('H:i') : $personalLastMsg->created_at->format('d/m') }}
                                    </span>
                                @endif
                            </div>
                            <div class="mt-0.5 flex items-center justify-between gap-2">
                                <p class="text-xs truncate {{ $personalUnread > 0 ? 'text-slate-800 font-semibold' : 'text-slate-500' }}">
                                    @if($personalLastMsg)
                                        {{ \Illuminate\Support\Str::limit(str_replace(["\r", "\n"], ' ', $personalLastMsg->body), 38) }}
                                    @else
                                        Obrolan umum dengan tim brand
                                    @endif
                                </p>
                                @if($personalUnread > 0)
                                    <span class="inline-flex items-center justify-center min-w-[18px] h-[18px] px-1.5 rounded-full bg-primary text-white text-xs font-mono font-bold tabular-nums shrink-0">
                                        {{ $personalUnread }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    </button>

                    @if($kolDeals->isNotEmpty())
                        <div class="px-3 pt-3 pb-1 text-xs font-mono font-bold uppercase tracking-wider text-slate-400">
                            Room Campaign ({{ $kolDeals->count() }})
                        </div>

                        @foreach($kolDeals as $deal)
                            @php
                                $isActiveDeal = $activeRoom === $deal->id;
                                $picName = $deal->campaign?->creator?->name;
                                $dealLastMsg = $deal->latestMessage;
                                $dealUnread = (int) ($roomUnreadCounts[$deal->id] ?? 0);
                            @endphp
                            <button
                                type="button"
                                wire:click="selectRoom('{{ $deal->id }}')"
                                class="w-full text-left px-3 py-2.5 rounded-xl flex items-start gap-3 transition-all duration-150 ease-out active:scale-[0.99] {{ $isActiveDeal ? 'bg-white shadow-2xs ring-1 ring-slate-200/90' : 'hover:bg-white/70' }}"
                            >
                                <div class="relative shrink-0">
                                    <div class="h-9 w-9 rounded-xl flex items-center justify-center border font-mono text-sm font-bold {{ $isActiveDeal ? 'bg-primary/10 text-primary border-primary/20' : 'bg-white text-slate-600 border-slate-200/80' }}">
                                        {{ strtoupper(substr($deal->campaign?->name ?? 'CP', 0, 2)) }}
                                    </div>
                                    @if($dealUnread > 0)
                                        <span class="absolute -top-1 -right-1 h-2.5 w-2.5 rounded-full bg-primary ring-2 ring-white"></span>
                                    @endif
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-sm font-bold text-slate-900 truncate">
                                            {{ $deal->campaign?->name ?? 'Campaign' }}
                                        </span>
                                        @if($dealLastMsg)
                                            <span class="text-xs font-mono tabular-nums {{ $dealUnread > 0 ? 'text-primary font-bold' : 'text-slate-400' }} shrink-0">
                                                {{ $dealLastMsg->created_at->isToday() ? $dealLastMsg->created_at->format('H:i') : $dealLastMsg->created_at->format('d/m') }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="mt-0.5 flex items-center justify-between gap-2">
                                        <span class="text-xs truncate {{ $dealUnread > 0 ? 'text-slate-800 font-semibold' : 'text-slate-500' }}">
                                            @if($dealLastMsg)
                                                {{ \Illuminate\Support\Str::limit(str_replace(["\r", "\n"], ' ', $dealLastMsg->body), 34) }}
                                            @elseif($picName)
                                                PIC: <span class="font-medium text-slate-700">{{ $picName }}</span>
                                            @else
                                                {{ strtoupper(str_replace('_', ' ', $deal->deal_status ?: 'contacted')) }}
                                            @endif
                                        </span>
                                        @if($dealUnread > 0)
                                            <span class="inline-flex items-center justify-center min-w-[18px] h-[18px] px-1.5 rounded-full bg-primary text-white text-xs font-mono font-bold tabular-nums shrink-0">
                                                {{ $dealUnread }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </button>
                        @endforeach
                    @endif
                </div>

                {{-- Participating Specialists Strip --}}
                @if($teamParticipants->isNotEmpty())
                    <div class="p-3 border-t border-slate-200/70 bg-white/80 space-y-2 shrink-0">
                        <div class="text-xs font-mono font-bold uppercase tracking-wider text-slate-400">
                            Tim Specialist Terhubung
                        </div>
                        <div class="space-y-1.5">
                            @foreach($teamParticipants as $member)
                                @php $mAvatar = $member->avatarUrl(); @endphp
                                <div class="flex items-center gap-2 text-sm">
                                    @if($mAvatar)
                                        <img src="{{ $mAvatar }}" alt="{{ $member->name }}" class="h-6 w-6 rounded-full object-cover border border-slate-200 shrink-0" />
                                    @else
                                        <div class="h-6 w-6 rounded-full bg-slate-100 text-slate-700 font-mono text-xs font-bold flex items-center justify-center border border-slate-200 shrink-0">
                                            {{ strtoupper(substr($member->name, 0, 2)) }}
                                        </div>
                                    @endif
                                    <span class="font-semibold text-slate-800 truncate">{{ $member->name }}</span>
                                    <span class="ml-auto px-1.5 py-0.5 rounded bg-slate-100 text-xs font-mono uppercase text-slate-500 shrink-0">
                                        {{ $member->role === 'admin' ? 'Admin' : 'Specialist' }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            {{-- RIGHT PANE: MESSAGE THREAD --}}
            <div class="lg:col-span-9 flex flex-col bg-white min-h-0" wire:poll.5s>
                {{-- Thread Context Header --}}
                <div class="px-4 py-2.5 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-2 bg-white shrink-0">
                    <div class="min-w-0">
                        @if($selectedDeal)
                            <div class="flex items-center gap-2">
                                <h2 class="text-sm font-bold text-slate-900 truncate">{{ $selectedDeal->campaign?->name ?? 'Campaign' }}</h2>
                                <span class="px-1.5 py-0.5 rounded-md bg-slate-100 border border-slate-200/80 text-xs font-mono font-semibold uppercase text-slate-600">
                                    {{ str_replace('_', ' ', $selectedDeal->deal_status ?: 'contacted') }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5">
                                @if($selectedDeal->campaign?->creator)
                                    PIC Campaign: <span class="font-semibold text-slate-700">{{ $selectedDeal->campaign->creator->name }}</span>
                                @else
                                    Obrolan khusus untuk campaign ini
                                @endif
                            </p>
                        @else
                            <h2 class="text-sm font-bold text-slate-900">Personal Chat</h2>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Obrolan umum bersama tim Admin &amp; KOL Specialist di luar campaign tertentu.
                            </p>
                        @endif
                    </div>

                    <a
                        href="{{ route('portal.deliverables') }}"
                        class="btn btn-ghost btn-xs text-slate-600 hover:text-slate-900 hover:bg-slate-100 gap-1"
                    >
                        Deliverables
                        <x-icon name="o-arrow-right" class="w-3 h-3" />
                    </a>
                </div>

                {{-- Messages Canvas --}}
                <div
                    class="flex-1 overflow-y-auto px-4 py-3 space-y-2.5 bg-slate-50/40"
                    x-data
                    x-init="$nextTick(() => { $el.scrollTop = $el.scrollHeight })"
                    x-effect="$nextTick(() => { $el.scrollTop = $el.scrollHeight })"
                >
                    @php $lastDate = null; @endphp
                    @forelse($messages as $msg)
                        @php
                            $isOwn = ! $msg->isFromTeam();
                            $campaignName = $msg->campaignKol?->campaign?->name;
                            $senderAvatar = $msg->sender?->avatarUrl();
                            $senderRoleLabel = $msg->sender?->role === 'admin' ? 'Admin' : 'KOL Specialist';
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

                        <div class="flex items-end gap-2.5 {{ $isOwn ? 'justify-end' : 'justify-start' }}">
                            {{-- Team Sender Avatar (Left) --}}
                            @if(! $isOwn)
                                @if($senderAvatar)
                                    <img src="{{ $senderAvatar }}" alt="{{ $msg->sender?->name }}" class="h-7 w-7 rounded-full object-cover border border-slate-200 shrink-0 mb-0.5" />
                                @else
                                    <div class="h-7 w-7 rounded-full bg-slate-900 text-white font-mono text-xs font-bold flex items-center justify-center shrink-0 mb-0.5">
                                        {{ strtoupper(substr($msg->sender?->name ?? 'TM', 0, 2)) }}
                                    </div>
                                @endif
                            @endif

                            <div class="flex flex-col max-w-[80%] sm:max-w-[70%] {{ $isOwn ? 'items-end' : 'items-start' }}">
                                <div class="flex flex-wrap items-center gap-1.5 mb-1 px-0.5">
                                    <span class="text-xs font-bold text-slate-700">
                                        {{ $isOwn ? 'Anda' : ($msg->sender?->name ?? 'Tim Brand') }}
                                    </span>
                                    @if(! $isOwn)
                                        <span class="px-1.5 py-0.5 rounded bg-slate-200/70 text-xs font-mono font-semibold text-slate-600">
                                            {{ $senderRoleLabel }}
                                        </span>
                                    @endif
                                    @if($msg->message_type === 'sow_broadcast')
                                        <span class="px-1.5 py-0.5 rounded-md bg-emerald-50 border border-emerald-200/80 text-xs font-mono font-semibold text-emerald-700">
                                            SoW Resmi
                                        </span>
                                    @endif
                                </div>

                                <div class="rounded-2xl px-3.5 py-2.5 text-sm leading-relaxed {{ $isOwn ? 'bg-primary text-white rounded-br-sm shadow-2xs' : 'bg-white border border-slate-200/90 text-slate-800 rounded-bl-sm shadow-2xs' }}">
                                    <div class="whitespace-pre-line break-words">{{ $msg->body }}</div>
                                    <div class="mt-1 flex items-center justify-end gap-1 text-xs font-mono tabular-nums {{ $isOwn ? 'text-white/75' : 'text-slate-400' }}">
                                        <span>{{ $msg->created_at->format('H:i') }}</span>
                                        @if($isOwn)
                                            <span>&middot;</span>
                                            <span>{{ $msg->read_at ? 'Dibaca Tim' : 'Terkirim' }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="h-full flex flex-col items-center justify-center py-14 text-center space-y-2">
                            <div class="h-10 w-10 rounded-2xl bg-white border border-slate-200/80 flex items-center justify-center text-slate-400 shadow-2xs">
                                <x-icon name="o-chat-bubble-oval-left-ellipsis" class="w-5 h-5" />
                            </div>
                            <div class="text-sm font-bold text-slate-700">Belum ada pesan di saluran ini</div>
                            <p class="text-xs text-slate-500 max-w-xs">
                                Kirim pertanyaan atau konfirmasi kerja sama ke tim KOL Specialist melalui kotak pesan di bawah.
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
                            placeholder="{{ $selectedDeal ? 'Tulis pesan di room ' . ($selectedDeal->campaign?->name ?? 'Campaign') . '...' : 'Tulis pesan di Personal Chat...' }}"
                            x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $wire.sendMessage(); }"
                            class="w-full border-0 bg-transparent px-3 pt-2 pb-1 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-0 resize-none leading-relaxed"
                            required
                        ></textarea>

                        <div class="flex flex-wrap items-center justify-between gap-2 px-2.5 py-1.5 border-t border-slate-200/60">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-xs font-semibold {{ $selectedDeal ? 'bg-primary/10 text-primary' : 'bg-slate-200/70 text-slate-700' }}">
                                    {{ $selectedDeal ? 'Room: ' . ($selectedDeal->campaign?->name ?? 'Campaign') : 'Personal Chat' }}
                                </span>
                                <span class="hidden sm:inline text-xs font-mono text-slate-400">Enter kirim · Shift+Enter baris baru</span>
                            </div>

                            <button
                                type="submit"
                                class="btn btn-primary btn-sm h-8 min-h-0 px-3.5 text-sm font-semibold gap-1.5 rounded-lg active:scale-[0.97] transition-transform duration-150 ease-out"
                            >
                                <x-icon name="o-paper-airplane" class="w-3.5 h-3.5" wire:loading.remove wire:target="sendMessage" />
                                <span wire:loading wire:target="sendMessage" class="loading loading-spinner loading-xs"></span>
                                Kirim
                            </button>
                        </div>
                    </div>
                    @error('messageBody') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                </form>
            </div>
        </div>
    @endif
</div>
