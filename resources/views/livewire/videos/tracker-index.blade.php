<div class="space-y-6">
    {{-- HEADER & ACTIONS --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200">
        <div>
            <div class="flex items-center gap-2 text-[11px] font-mono tracking-wider text-slate-400 uppercase">
                <span>Post-Publish Monitoring / H+7 Tracker</span>
                <span>&middot;</span>
                <span class="font-bold text-slate-600">{{ $totalTracked }} Konten Live</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">
                H+7 Auto Tracker
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Pemantauan otomatis metrik penayangan (views, likes, engagement rate) tepat 7 hari setelah video tayang ke publik.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('videos.reviews') }}" class="btn btn-sm btn-ghost border border-slate-300 text-slate-700 text-xs font-medium">
                &larr; Review Draf Video
            </a>
            <a href="{{ route('analytics.llm-audit') }}" class="btn btn-sm btn-primary text-xs font-medium">
                Lihat Hasil Audit AI
            </a>
        </div>
    </div>

    {{-- METRIC STATS STRIP (Anti-Slop Utilitarian Linear Design) --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 border border-slate-200 bg-white rounded-xl divide-y sm:divide-y-0 sm:divide-x divide-slate-200">
        <div class="p-4">
            <span class="text-[11px] font-medium text-slate-500 uppercase tracking-wider">Total Konten Live</span>
            <p class="text-2xl font-semibold font-mono tracking-tight text-slate-900 mt-1">
                {{ number_format($totalTracked) }}
            </p>
            <p class="text-[11px] text-slate-400 mt-0.5">Semua platform</p>
        </div>

        <div class="p-4">
            <span class="text-[11px] font-medium text-slate-500 uppercase tracking-wider">Menunggu H+7</span>
            <p class="text-2xl font-semibold font-mono tracking-tight text-amber-600 mt-1">
                {{ number_format($pendingScrapes) }}
            </p>
            <p class="text-[11px] text-slate-400 mt-0.5">Jadwal scraping Apify</p>
        </div>

        <div class="p-4">
            <span class="text-[11px] font-medium text-slate-500 uppercase tracking-wider">Scraping Selesai</span>
            <p class="text-2xl font-semibold font-mono tracking-tight text-emerald-600 mt-1">
                {{ number_format($completedScrapes) }}
            </p>
            <p class="text-[11px] text-slate-400 mt-0.5">Metrik tersimpan</p>
        </div>

        <div class="p-4">
            <span class="text-[11px] font-medium text-slate-500 uppercase tracking-wider">Total Akumulasi Views</span>
            <p class="text-2xl font-semibold font-mono tracking-tight text-slate-900 mt-1">
                {{ number_format($totalViewsTracked) }}
            </p>
            <p class="text-[11px] text-slate-400 mt-0.5">Penayangan audiens</p>
        </div>
    </div>

    {{-- FILTER BAR --}}
    <div class="border border-slate-200 bg-white rounded-xl p-3.5 flex flex-col sm:flex-row items-center gap-3">
        <div class="relative w-full sm:flex-1">
            <x-icon name="o-magnifying-glass" class="absolute left-3 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-slate-400" />
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari nama KOL, campaign, atau tautan konten..."
                class="input input-bordered input-sm w-full pl-8 text-xs"
            />
        </div>

        <div class="flex items-center gap-2 w-full sm:w-auto">
            <select wire:model.live="platformFilter" class="select select-bordered select-sm text-xs">
                <option value="all">Semua Platform</option>
                <option value="tiktok">TikTok</option>
                <option value="instagram">Instagram</option>
                <option value="youtube">YouTube</option>
            </select>

            <select wire:model.live="statusFilter" class="select select-bordered select-sm text-xs">
                <option value="all">Semua Status Scraping</option>
                <option value="pending">Menunggu Jadwal (Pending)</option>
                <option value="completed">Selesai (Completed)</option>
                <option value="failed">Gagal (Failed)</option>
            </select>
        </div>
    </div>

    {{-- DATA TABLE (Kiri - Tengah - Kanan) --}}
    <div class="border border-slate-200 bg-white rounded-xl overflow-hidden shadow-2xs">
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-600 font-semibold text-[11px]">
                        {{-- Kolom Pertama: text-left --}}
                        <th class="py-3 px-4 text-left">KOL & Kampanye</th>
                        {{-- Kolom Tengah: text-center --}}
                        <th class="py-3 px-3 text-center">Platform & Tautan</th>
                        <th class="py-3 px-3 text-center">Tanggal Tayang (T0)</th>
                        <th class="py-3 px-3 text-center">Jadwal H+7</th>
                        <th class="py-3 px-3 text-center">Status Scrape</th>
                        <th class="py-3 px-3 text-center">Views Realisasi</th>
                        <th class="py-3 px-3 text-center">Engagement Rate</th>
                        {{-- Kolom Terakhir: text-right --}}
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($contents as $c)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            {{-- KOL & Kampanye (Kiri) --}}
                            <td class="py-3 px-4 text-left">
                                <p class="font-semibold text-slate-900">{{ $c->campaignKol?->kol?->name ?? 'Kreator' }}</p>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    <span class="text-primary font-medium">{{ $c->campaignKol?->campaign?->name ?? 'Non-Campaign' }}</span>
                                    @if($c->campaignTask)
                                        <span>•</span>
                                        <span class="font-mono font-semibold text-indigo-700">VT #{{ $c->campaignTask->task_number }} · {{ $c->campaignTask->title }}</span>
                                    @endif
                                    <span>•</span>
                                    <span class="font-mono text-slate-400">@ {{ $c->campaignKol?->kol?->username ?? '-' }}</span>
                                </p>
                            </td>

                            {{-- Platform & Tautan (Tengah) --}}
                            <td class="py-3 px-3 text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider {{ $c->platform === 'tiktok' ? 'bg-slate-900 text-white' : ($c->platform === 'instagram' ? 'bg-gradient-to-r from-purple-500 to-pink-500 text-white' : 'bg-red-600 text-white') }}">
                                    {{ $c->platform }}
                                </span>
                                <div class="mt-1">
                                    <a href="{{ $c->content_url }}" target="_blank" class="inline-flex items-center gap-1 text-primary hover:underline font-mono text-[11px]">
                                        <x-icon name="o-arrow-top-right-on-square" class="w-3 h-3" />
                                        <span>Buka Link</span>
                                    </a>
                                </div>
                            </td>

                            {{-- Tanggal Tayang (Tengah) --}}
                            <td class="py-3 px-3 text-center font-mono text-slate-600 text-[11px]">
                                {{ $c->published_at ? \Carbon\Carbon::parse($c->published_at)->format('d M Y') : '-' }}
                            </td>

                            {{-- Jadwal H+7 (Tengah) --}}
                            <td class="py-3 px-3 text-center font-mono text-[11px]">
                                @php
                                    $due = $c->scrape_due_at ? \Carbon\Carbon::parse($c->scrape_due_at) : null;
                                    $isPast = $due && $due->isPast();
                                @endphp
                                <span class="{{ $isPast && $c->scrape_status === 'pending' ? 'text-amber-600 font-bold' : 'text-slate-600' }}">
                                    {{ $due ? $due->format('d M Y') : '-' }}
                                </span>
                            </td>

                            {{-- Status Scrape (Tengah) --}}
                            <td class="py-3 px-3 text-center">
                                @if($c->scrape_status === 'completed')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Selesai
                                    </span>
                                @elseif($c->scrape_status === 'in_progress')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200 animate-pulse">
                                        Scraping...
                                    </span>
                                @elseif($c->scrape_status === 'failed')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        Gagal
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                        Terjadwal
                                    </span>
                                @endif
                            </td>

                            {{-- Views Realisasi (Tengah) --}}
                            <td class="py-3 px-3 text-center font-mono font-semibold text-slate-900">
                                {{ $c->metric ? number_format($c->metric->views) : '-' }}
                            </td>

                            {{-- Engagement Rate (Tengah) --}}
                            <td class="py-3 px-3 text-center font-mono text-slate-600">
                                {{ $c->metric ? $c->metric->engagement_rate . '%' : '-' }}
                            </td>

                            {{-- Aksi (Kanan) --}}
                            <td class="py-3 px-4 text-right">
                                <div class="dropdown dropdown-end {{ $loop->iteration > ($loop->count - 3) ? 'dropdown-top' : '' }}">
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
                                        class="dropdown-content z-30 menu p-1.5 shadow-lg bg-white rounded-xl border border-slate-200/80 w-48 text-xs font-medium space-y-0.5"
                                    >
                                        <li>
                                            <button
                                                type="button"
                                                wire:click="triggerScrape('{{ $c->id }}')"
                                                class="hover:text-primary text-slate-700"
                                            >
                                                <x-icon name="o-arrow-path" class="w-3.5 h-3.5 text-primary" />
                                                Picu Scraping Metrik
                                            </button>
                                        </li>
                                        @if($c->content_url)
                                            <li>
                                                <a
                                                    href="{{ $c->content_url }}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="hover:text-primary text-slate-700"
                                                >
                                                    <x-icon name="o-arrow-top-right-on-square" class="w-3.5 h-3.5 text-slate-400" />
                                                    Buka Konten Live
                                                </a>
                                            </li>
                                        @endif
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-400">
                                <div class="max-w-xs mx-auto space-y-2">
                                    <p class="font-semibold text-slate-700">Belum Ada Konten di Pelacakan H+7</p>
                                    <p class="text-xs text-slate-500">Konten akan otomatis muncul di sini setelah draf video disetujui dan ditandai LIVE di menu Review Drafts.</p>
                                    <div class="pt-1">
                                        <a href="{{ route('videos.reviews') }}" class="btn btn-primary btn-xs font-medium">Buka Review Drafts</a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($contents->hasPages())
            <div class="p-3 border-t border-slate-100">
                {{ $contents->links() }}
            </div>
        @endif
    </div>
</div>
