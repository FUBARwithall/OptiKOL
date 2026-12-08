<div class="space-y-6">
    {{-- HEADER & ACTIONS --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 text-xs font-mono tracking-wider text-slate-400 uppercase">
                <span>Post-Deal Workflow / Video &amp; Tracking</span>
                <span>&middot;</span>
                <span class="font-bold text-slate-600">{{ $totalTasks }} Task Aktif</span>
            </div>
            <h1 class="text-2xl font-black tracking-tight text-slate-900 mt-1">
                Video Review &amp; Live Tracker
            </h1>
            <p class="text-sm text-slate-500 mt-0.5">
                Pantau seluruh task konten kreator dari review draft hingga input link live dan scraping performa H+7.
            </p>
        </div>

        <div class="flex items-center gap-2.5 self-start sm:self-auto">
            <x-button label="Submit Draft Baru" icon="o-arrow-up-tray" class="btn-primary btn-sm font-semibold shadow-xs active:scale-[0.98] transition-transform duration-150 ease-out" wire:click="openSubmitModal" />
        </div>
    </div>

    {{-- KPI METRICS CARDS --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <x-stat-card label="Total Task Aktif" :value="number_format($totalTasks)" sub="Deliverable konten berjalan" />
        <x-stat-card label="Review / Revisi" :value="number_format($pendingReviews + $revisionRequests)" :sub="$revisionRequests . ' perlu revisi kreator'" />
        <x-stat-card label="Antrean Scrape H+7" :value="number_format($pendingScrapes)" :sub="$publishedCount . ' task sudah live'" />
        <x-stat-card label="Total Views Terkumpul" :value="number_format($totalViewsTracked)" sub="Agregat metrik realisasi" />
    </div>

    {{-- FILTER BAR --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
        <div class="flex flex-col sm:flex-row items-center gap-3">
            <div class="relative w-full sm:flex-1">
                <x-icon name="o-magnifying-glass" class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari judul task, nama KOL, atau campaign..."
                    class="input input-bordered input-sm w-full pl-9 text-sm"
                />
            </div>

            <div class="flex items-center gap-2 w-full sm:w-auto">
                <select wire:model.live="platformFilter" class="select select-bordered select-sm text-sm font-semibold">
                    <option value="all">Semua Platform</option>
                    <option value="tiktok">TikTok</option>
                    <option value="instagram">Instagram</option>
                    <option value="youtube">YouTube</option>
                </select>

                <select wire:model.live="statusFilter" class="select select-bordered select-sm text-sm font-semibold">
                    <option value="all">Semua Status Task</option>
                    <option value="pending_draft">Menunggu Draft</option>
                    <option value="in_review">Review Draft</option>
                    <option value="revision_requested">Perlu Revisi</option>
                    <option value="approved">Siap Tayang</option>
                    <option value="published">Sudah Tayang</option>
                    <option value="completed">Selesai</option>
                </select>
            </div>
        </div>
    </div>

    {{-- UNIFIED SINGLE TASK TABLE (DRAFT + LIVE + H+7 TRACKER) --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white shadow-2xs overflow-visible">
        <div class="overflow-x-auto lg:overflow-visible">
            <table class="table w-full text-sm">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200/80 text-slate-600 font-bold uppercase tracking-wider text-xs">
                        <th class="py-3.5 px-4 text-left">Task &amp; KOL</th>
                        <th class="py-3.5 px-3 text-center">Target &amp; Jadwal H+7</th>
                        <th class="py-3.5 px-3 text-center">Status &amp; Performa</th>
                        <th class="py-3.5 px-3 text-center">Link Draft / Live</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($tasks as $task)
                        @php
                            $deal = $task->campaignKol;
                            $kol = $deal?->kol;
                            $campaign = $deal?->campaign;
                            $latestDraft = $task->submissions->first();
                            $latestContent = $task->contents->first();
                            $liveUrl = $latestContent?->content_url ?: $latestDraft?->live_content_url;
                            $dueH7 = $latestContent?->scrape_due_at ? \Carbon\Carbon::parse($latestContent->scrape_due_at) : null;
                        @endphp
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            {{-- Task & KOL --}}
                            <td class="py-3 px-4 text-left">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center rounded bg-slate-900 px-1.5 py-0.5 font-mono text-xs font-bold text-white">
                                        VT #{{ $task->task_number }}
                                    </span>
                                    <span class="font-bold text-slate-900 text-sm">{{ $task->title }}</span>
                                </div>
                                <div class="text-xs text-slate-500 flex flex-wrap items-center gap-1.5 mt-1">
                                    <span class="font-semibold text-slate-700">{{ $kol?->name ?? 'KOL' }}</span>
                                    <span>&middot;</span>
                                    <span class="font-medium text-primary">{{ $campaign?->name ?? 'Campaign' }}</span>
                                    <span>&middot;</span>
                                    <span class="font-mono uppercase text-slate-400">{{ $task->platform }} &middot; {{ $task->contentTypeLabel() }}</span>
                                </div>
                            </td>

                            {{-- Target & Jadwal H+7 --}}
                            <td class="py-3 px-3 text-center font-mono text-xs text-slate-600 whitespace-nowrap">
                                <div>{{ $task->due_date ? 'Target: ' . $task->due_date->format('d M Y') : 'Fleksibel' }}</div>
                                @if($latestContent)
                                    <div class="mt-0.5 text-slate-500">
                                        Live: {{ $latestContent->published_at ? \Carbon\Carbon::parse($latestContent->published_at)->format('d M Y') : '-' }}
                                        @if($dueH7)
                                            &middot; <span class="{{ $dueH7->isPast() && $latestContent->scrape_status === 'pending' ? 'text-amber-600 font-bold' : '' }}">H+7: {{ $dueH7->format('d M') }}</span>
                                        @endif
                                    </div>
                                @endif
                            </td>

                            {{-- Status & Performa --}}
                            <td class="py-3 px-3 text-center whitespace-nowrap">
                                <span class="inline-block px-2.5 py-0.5 rounded border text-xs font-semibold {{ $task->statusBadgeClass() }}">
                                    {{ $task->statusLabel() }}
                                </span>
                                @if($latestContent)
                                    <div class="mt-1 flex items-center justify-center gap-1.5 text-xs font-mono">
                                        @if($latestContent->scrape_status === 'completed')
                                            <span class="text-emerald-700 font-semibold">
                                                {{ $latestContent->metric ? number_format($latestContent->metric->views) . ' views · ' . number_format($latestContent->metric->engagement_rate, 2) . '% ER' : 'Scrape Selesai' }}
                                            </span>
                                        @elseif($latestContent->scrape_status === 'in_progress')
                                            <span class="text-blue-700 font-semibold animate-pulse">Scraping...</span>
                                        @elseif($latestContent->scrape_status === 'failed')
                                            <span class="text-rose-600 font-semibold">Scrape Gagal</span>
                                        @else
                                            <span class="text-slate-500">H+7 Terjadwal</span>
                                        @endif
                                    </div>
                                @endif
                            </td>

                            {{-- Link Draft / Live --}}
                            <td class="py-3 px-3 text-center">
                                <div class="inline-flex flex-wrap items-center justify-center gap-2">
                                    @if($latestDraft)
                                        <a
                                            href="{{ route('videos.reviews.show', $latestDraft->id) }}"
                                            class="inline-flex items-center gap-1 rounded-md border border-indigo-200 bg-indigo-50 px-2 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 transition-colors"
                                        >
                                            <x-icon name="o-play-circle" class="w-3.5 h-3.5" />
                                            Draft v{{ $latestDraft->version }}
                                        </a>
                                    @else
                                        <span class="text-xs text-slate-400">Belum ada draft</span>
                                    @endif

                                    @if($liveUrl)
                                        <a
                                            href="{{ $liveUrl }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center gap-1 rounded-md border border-emerald-200 bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 transition-colors"
                                        >
                                            <x-icon name="o-arrow-top-right-on-square" class="w-3.5 h-3.5" />
                                            Live
                                        </a>
                                    @endif
                                </div>
                            </td>

                            {{-- Aksi --}}
                            <td class="py-3 px-4 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    @if($latestDraft)
                                        <a
                                            href="{{ route('videos.reviews.show', $latestDraft->id) }}"
                                            class="btn btn-xs btn-outline border-slate-300 text-slate-700 hover:border-primary hover:text-primary font-semibold"
                                        >
                                            Review Draft
                                        </a>
                                    @else
                                        <button
                                            type="button"
                                            wire:click="openSubmitModalForTask('{{ $task->id }}')"
                                            class="btn btn-xs btn-ghost text-primary hover:bg-primary/10 font-semibold"
                                        >
                                            Upload Draft
                                        </button>
                                    @endif

                                    @if($latestContent)
                                        <button
                                            type="button"
                                            wire:click="triggerScrape('{{ $latestContent->id }}')"
                                            wire:loading.attr="disabled"
                                            class="btn btn-xs btn-outline border-slate-300 text-slate-700 hover:border-primary hover:text-primary font-semibold"
                                        >
                                            <x-icon name="o-arrow-path" class="w-3.5 h-3.5" />
                                            Scrape Now
                                        </button>
                                    @elseif(! $liveUrl)
                                        <button
                                            type="button"
                                            wire:click="openPublishModalForTask('{{ $task->id }}')"
                                            class="btn btn-xs btn-primary font-semibold"
                                        >
                                            Input Live
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-slate-400">
                                <div class="max-w-xs mx-auto space-y-2">
                                    <div class="h-10 w-10 mx-auto rounded-full bg-slate-100 flex items-center justify-center text-slate-400">
                                        <x-icon name="o-video-camera-slash" class="w-5 h-5" />
                                    </div>
                                    <p class="font-bold text-slate-700">Belum Ada Task Konten</p>
                                    <p class="text-sm text-slate-500">Task konten akan muncul di sini setelah dibuat di Deal Pipeline.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($tasks->hasPages())
            <div class="p-3 border-t border-slate-100">
                {{ $tasks->links() }}
            </div>
        @endif
    </div>

    {{-- MODAL KONFIRMASI HAPUS DRAFT --}}
    <x-modal wire:model="showDeleteModal" title="Hapus Draft Video?" class="backdrop-blur-sm" box-class="max-w-sm rounded-2xl border border-slate-200/80 shadow-2xl">
        <div class="space-y-4">
            <p class="text-sm text-slate-600 leading-relaxed">
                Draft <strong class="text-slate-900">{{ $deletingSubmissionLabel }}</strong> beserta seluruh catatan revisinya akan dihapus permanen.
            </p>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" wire:click="$set('showDeleteModal', false)" class="btn btn-ghost btn-sm text-sm font-semibold">Batal</button>
                <button type="button" wire:click="deleteSubmission" class="btn btn-error btn-sm text-sm font-semibold text-white">Ya, Hapus Draft</button>
            </div>
        </div>
    </x-modal>

    {{-- FULLSCREEN REVIEW WORKSPACE --}}
    @if($showReviewDrawer && $activeSubmission)
        <div
            class="fixed inset-0 z-50 bg-white flex flex-col overflow-hidden"
            x-data="{
                captureTimestamp() {
                    const v = this.$refs.draftVideo;
                    if (!v || Number.isNaN(v.currentTime)) return;
                    const total = Math.floor(v.currentTime);
                    const mins = String(Math.floor(total / 60)).padStart(2, '0');
                    const secs = String(total % 60).padStart(2, '0');
                    $wire.set('newTimestamp', `${mins}:${secs}`);
                    this.$nextTick(() => this.$refs.notesInput?.focus());
                },
                seekToTimestamp(ts) {
                    const v = this.$refs.draftVideo;
                    if (!v || !ts) return;
                    const parts = ts.split(':').map(Number);
                    if (parts.some(Number.isNaN)) return;
                    const seconds = parts.length === 2 ? (parts[0] * 60 + parts[1]) : parts[0];
                    v.currentTime = seconds;
                    v.play?.();
                }
            }"
        >
            {{-- Header --}}
            <div class="px-6 py-3.5 border-b border-slate-200/80 flex items-center justify-between bg-slate-50/70 shrink-0">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-mono font-bold text-primary">v{{ $activeSubmission->version }}</span>
                        <span class="text-sm text-slate-300">•</span>
                        <h2 class="text-base font-black text-slate-900">
                            Review: {{ $activeSubmission->campaignKol?->kol?->name }}
                        </h2>
                    </div>
                    <p class="text-sm text-slate-500 mt-0.5">
                        {{ $activeSubmission->campaignKol?->campaign?->name }} — diajukan oleh {{ $activeSubmission->submitter?->name ?? 'Kreator' }}
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <a href="{{ $activeSubmission->video_url }}" target="_blank" rel="noopener" class="btn btn-xs btn-ghost border border-slate-300 text-slate-700 font-semibold">
                        Buka Tab Baru &nearr;
                    </a>
                    <button wire:click="closeReview" class="btn btn-sm btn-ghost border border-slate-200 text-slate-600 gap-1 text-sm font-semibold">
                        <x-icon name="o-x-mark" class="w-4 h-4" />
                        Tutup
                    </button>
                </div>
            </div>

            {{-- Fullscreen Split-View Content --}}
            <div class="flex-1 overflow-y-auto lg:overflow-hidden">
                <div class="grid grid-cols-1 lg:grid-cols-12 h-full divide-y lg:divide-y-0 lg:divide-x divide-slate-200">
                    {{-- LEFT COLUMN (7 Cols): FULL MINIPLAYER & DRAFT CAPTION --}}
                    <div class="lg:col-span-7 p-5 lg:p-6 space-y-4 lg:h-full lg:overflow-y-auto bg-slate-50/40">
                        <div class="rounded-xl border border-slate-200/90 bg-white overflow-hidden" wire:key="miniplayer-{{ $activeSubmission->id }}">
                            <div class="px-4 py-2.5 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between gap-2">
                                <span class="text-sm font-bold text-slate-800">
                                    Miniplayer Draft <span class="font-mono text-xs font-normal text-slate-400">· {{ $activeEmbed['provider'] }}</span>
                                </span>
                                <span class="text-xs font-mono text-slate-400 truncate max-w-md">{{ $activeSubmission->video_url }}</span>
                            </div>

                            <div class="p-3 bg-slate-950">
                                @if($activeEmbed['type'] === 'video')
                                    <div class="aspect-video w-full max-h-[65vh] mx-auto overflow-hidden rounded-lg bg-black">
                                        <video
                                            x-ref="draftVideo"
                                            src="{{ $activeEmbed['src'] }}"
                                            controls
                                            preload="metadata"
                                            class="w-full h-full object-contain"
                                        ></video>
                                    </div>
                                @elseif($activeEmbed['type'] === 'iframe')
                                    <div class="aspect-video w-full max-h-[65vh] mx-auto overflow-hidden rounded-lg bg-slate-900">
                                        <iframe
                                            src="{{ $activeEmbed['src'] }}"
                                            allow="autoplay; encrypted-media; fullscreen"
                                            allowfullscreen
                                            class="w-full h-full border-0"
                                        ></iframe>
                                    </div>
                                @else
                                    <div class="aspect-video w-full max-h-[65vh] mx-auto rounded-lg border border-slate-800 bg-slate-900 flex flex-col items-center justify-center p-6 text-center space-y-2">
                                        <p class="text-sm text-slate-300">Preview embed tidak tersedia untuk domain tautan ini.</p>
                                        <a href="{{ $activeSubmission->video_url }}" target="_blank" rel="noopener" class="btn btn-primary btn-xs text-sm font-semibold">
                                            Buka Video di Tab Baru &nearr;
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- Draft Caption --}}
                        @if($activeSubmission->caption_draft)
                            <div class="rounded-xl border border-slate-200/90 bg-white p-4 space-y-2">
                                <span class="text-sm font-bold text-slate-800">Draft Caption & Hashtag</span>
                                <div class="p-3 bg-slate-50 border border-slate-200/60 rounded-lg text-sm text-slate-700 whitespace-pre-wrap leading-relaxed">
                                    {{ $activeSubmission->caption_draft }}
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- RIGHT COLUMN (5 Cols): STATUS, TIMESTAMP NOTE FORM, REVISION TIMELINE --}}
                    <div class="lg:col-span-5 p-5 lg:p-6 space-y-5 lg:h-full lg:overflow-y-auto bg-white">
                            {{-- Status Banner & Quick Action --}}
                            <div class="rounded-xl border p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $activeSubmission->status === 'approved' ? 'bg-emerald-50/60 border-emerald-200' : ($activeSubmission->status === 'revision_requested' ? 'bg-rose-50/60 border-rose-200' : 'bg-amber-50/60 border-amber-200') }}">
                                <div>
                                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Status Saat Ini</span>
                                    <div class="text-sm font-black {{ $activeSubmission->status === 'approved' ? 'text-emerald-800' : ($activeSubmission->status === 'revision_requested' ? 'text-rose-800' : 'text-amber-800') }}">
                                        {{ strtoupper(str_replace('_', ' ', $activeSubmission->status)) }}
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    @if($activeSubmission->status !== 'approved')
                                        <button
                                            wire:click="updateSubmissionStatus('approved')"
                                            class="btn btn-sm btn-success text-white font-bold active:scale-[0.98] transition-transform duration-150 ease-out"
                                        >
                                            <x-icon name="o-check-circle" class="w-4 h-4" />
                                            <span>Setujui</span>
                                        </button>
                                    @endif

                                    @if($activeSubmission->status !== 'revision_requested')
                                        <button
                                            wire:click="updateSubmissionStatus('revision_requested')"
                                            class="btn btn-sm btn-outline btn-error font-bold active:scale-[0.98] transition-transform duration-150 ease-out"
                                        >
                                            <x-icon name="o-arrow-path" class="w-4 h-4" />
                                            <span>Minta Revisi</span>
                                        </button>
                                    @endif

                                    @if($activeSubmission->status === 'approved' && ! $activeSubmission->live_content_url)
                                        <button
                                            wire:click="openPublishModal('{{ $activeSubmission->id }}')"
                                            class="btn btn-sm btn-primary font-bold active:scale-[0.98] transition-transform duration-150 ease-out"
                                        >
                                            <x-icon name="o-arrow-up-right" class="w-4 h-4" />
                                            <span>Jadwalkan Live</span>
                                        </button>
                                    @endif
                                </div>
                            </div>

                            {{-- FORM TAMBAH CATATAN REVIEW BARU --}}
                            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                                <span class="text-sm font-bold text-slate-900">Beri Catatan / Revisi Baru</span>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <div class="flex items-center justify-between">
                                            <label class="text-xs font-bold uppercase text-slate-500">Detik / Menit</label>
                                            @if($activeEmbed['type'] === 'video')
                                                <button
                                                    type="button"
                                                    @click="captureTimestamp()"
                                                    class="text-xs font-mono font-semibold text-primary hover:underline"
                                                >
                                                    Capture Detik
                                                </button>
                                            @endif
                                        </div>
                                        <input
                                            type="text"
                                            wire:model="newTimestamp"
                                            placeholder="Contoh: 00:24"
                                            class="input input-bordered input-sm w-full font-mono text-sm mt-1"
                                        />
                                    </div>
                                    <div>
                                        <label class="text-xs font-bold uppercase text-slate-500">Kategori Feedback</label>
                                        <select wire:model="newFeedbackType" class="select select-bordered select-sm w-full text-sm mt-1">
                                            <option value="fix">Perbaikan / Edit (Fix)</option>
                                            <option value="compliance">Kepatuhan Brief (Compliance)</option>
                                            <option value="visual">Visual & Angle Produk</option>
                                            <option value="audio">Audio / Musik / VO</option>
                                            <option value="retake">Retake Ulang Scene</option>
                                            <option value="general">Catatan Umum</option>
                                        </select>
                                    </div>
                                </div>

                                <div>
                                    <label class="text-xs font-bold uppercase text-slate-500">Uraian Catatan Revisi</label>
                                    <textarea
                                        x-ref="notesInput"
                                        wire:model="newNotes"
                                        rows="3"
                                        placeholder="Jelaskan bagian mana yang perlu disesuaikan oleh kreator..."
                                        class="textarea textarea-bordered textarea-sm w-full text-sm mt-1"
                                    ></textarea>
                                    @error('newNotes') <span class="text-rose-500 text-xs">{{ $message }}</span> @enderror
                                </div>

                                <div class="flex justify-end">
                                    <button
                                        wire:click="addReviewNote"
                                        class="btn btn-primary btn-sm font-semibold active:scale-[0.98] transition-transform duration-150 ease-out"
                                    >
                                        <x-icon name="o-paper-airplane" class="w-3.5 h-3.5" />
                                        <span>Simpan Catatan</span>
                                    </button>
                                </div>
                            </div>

                            {{-- DAFTAR CATATAN REVISI (TIMELINE) --}}
                            <div class="space-y-3">
                                <div class="flex items-center justify-between">
                                    <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                                        <span>Catatan Timestamped</span>
                                        <span class="font-mono text-sm text-slate-500">({{ $activeSubmission->reviews->count() }})</span>
                                    </h3>
                                </div>

                                <div class="space-y-2">
                                    @forelse($activeSubmission->reviews as $rev)
                                        <div class="rounded-xl border p-3.5 bg-white border-slate-200 shadow-2xs">
                                            <div class="space-y-1 min-w-0">
                                                <div class="flex flex-wrap items-center gap-2 text-xs font-mono">
                                                    @if($rev->timestamp_marker)
                                                        @if($activeEmbed['type'] === 'video')
                                                            <button
                                                                type="button"
                                                                @click="seekToTimestamp('{{ $rev->timestamp_marker }}')"
                                                                class="font-bold text-slate-900 underline underline-offset-2 hover:text-primary"
                                                                title="Lompat ke detik {{ $rev->timestamp_marker }}"
                                                            >
                                                                [{{ $rev->timestamp_marker }}]
                                                            </button>
                                                        @else
                                                            <span class="font-bold text-slate-900">[{{ $rev->timestamp_marker }}]</span>
                                                        @endif
                                                    @endif
                                                    <span class="uppercase font-semibold {{ $rev->feedback_type === 'retake' ? 'text-rose-700' : 'text-slate-500' }}">
                                                        {{ $rev->feedback_type }}
                                                    </span>
                                                    <span class="text-slate-400">&middot; {{ $rev->reviewer?->name ?? 'Reviewer' }}</span>
                                                </div>
                                                <p class="text-sm text-slate-800 leading-normal">
                                                    {{ $rev->notes }}
                                                </p>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="p-6 text-center border border-dashed border-slate-200 rounded-xl text-slate-400 text-sm">
                                            Belum ada catatan revisi pada versi draft ini.
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL SUBMIT DRAFT BARU --}}
    @if($showSubmitModal)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4 animate-in fade-in zoom-in-95 duration-150">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <h3 class="text-base font-black text-slate-900">Pengajuan Draft Video Baru</h3>
                    <button wire:click="$set('showSubmitModal', false)" class="btn btn-xs btn-circle btn-ghost text-slate-400">✕</button>
                </div>

                <div class="space-y-3">
                    @if($submitContextLocked && $submitContextLabel !== '')
                        <div class="rounded-xl border border-slate-200/80 bg-slate-50/80 px-3.5 py-2.5 text-xs font-semibold text-slate-700">
                            {{ $submitContextLabel }}
                        </div>
                    @else
                        <div>
                            <label class="text-sm font-bold text-slate-700">Pilih Penugasan Campaign &amp; KOL</label>
                            <select wire:model.live="submitCampaignKolId" class="select select-bordered select-sm w-full text-sm mt-1">
                                <option value="">-- Pilih Campaign &amp; KOL --</option>
                                @foreach($availableDeals as $deal)
                                    <option value="{{ $deal->id }}">
                                        {{ $deal->campaign?->name }} — {{ $deal->kol?->name }} (@ {{ $deal->kol?->username }})
                                    </option>
                                @endforeach
                            </select>
                            @error('submitCampaignKolId') <span class="text-rose-500 text-xs">{{ $message }}</span> @enderror
                        </div>

                        @if($availableTasksForDeal->isNotEmpty())
                            <div>
                                <label class="text-sm font-bold text-slate-700">Pilih Task Konten (VT)</label>
                                <select wire:model="submitCampaignTaskId" class="select select-bordered select-sm w-full text-sm mt-1">
                                    <option value="">-- Pilih Task (Opsional) --</option>
                                    @foreach($availableTasksForDeal as $t)
                                        <option value="{{ $t->id }}">
                                            VT #{{ $t->task_number }}: {{ $t->title }} ({{ strtoupper($t->platform) }} · {{ $t->contentTypeLabel() }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('submitCampaignTaskId') <span class="text-rose-500 text-xs">{{ $message }}</span> @enderror
                            </div>
                        @endif
                    @endif

                    <div>
                        <label class="text-sm font-bold text-slate-700">Tautan Draft Video (Google Drive / Loom)</label>
                        <input
                            type="url"
                            wire:model="submitVideoUrl"
                            placeholder="https://drive.google.com/... atau https://loom.com/share/..."
                            class="input input-bordered input-sm w-full text-sm mt-1 font-mono"
                        />
                        @error('submitVideoUrl') <span class="text-rose-500 text-xs">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="text-sm font-bold text-slate-700">Rencana Caption & Tagar (Opsional)</label>
                        <textarea
                            wire:model="submitCaptionDraft"
                            rows="3"
                            placeholder="Tuliskan draft caption yang akan diupload bersama video..."
                            class="textarea textarea-bordered textarea-sm w-full text-sm mt-1"
                        ></textarea>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button wire:click="$set('showSubmitModal', false)" class="btn btn-sm btn-ghost text-sm">Batal</button>
                    <button wire:click="saveDraftSubmission" class="btn btn-sm btn-primary text-sm font-bold active:scale-[0.98] transition-transform duration-150 ease-out">
                        Kirimkan Draft
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL SET PUBLISH / LIVE --}}
    @if($showPublishModal)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl space-y-4 animate-in fade-in zoom-in-95 duration-150">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div>
                        <h3 class="text-base font-black text-slate-900">Jadwalkan Konten Live (H+7)</h3>
                        <p class="text-xs text-slate-500">Mulai pemantauan performa otomatis 7 hari setelah tayang.</p>
                    </div>
                    <button wire:click="$set('showPublishModal', false)" class="btn btn-xs btn-circle btn-ghost text-slate-400">✕</button>
                </div>

                <div class="space-y-3">
                    @if($publishContextLabel !== '')
                        <div class="rounded-xl border border-slate-200/80 bg-slate-50/80 px-3.5 py-2.5 text-xs font-semibold text-slate-700">
                            {{ $publishContextLabel }}
                        </div>
                    @endif

                    <div>
                        <label class="text-sm font-bold text-slate-700">Tautan Konten Publik (Live URL)</label>
                        <input
                            type="url"
                            wire:model="publishLiveUrl"
                            placeholder="https://www.tiktok.com/@kreator/video/..."
                            class="input input-bordered input-sm w-full text-sm mt-1 font-mono"
                        />
                        @error('publishLiveUrl') <span class="text-rose-500 text-xs">{{ $message }}</span> @enderror
                    </div>

                    <p class="text-xs text-slate-500">
                        Tanggal tayang otomatis dicatat hari ini ({{ now()->format('d M Y') }}) dan jadwal scraping H+7 diatur untuk {{ now()->addDays(7)->format('d M Y') }}.
                    </p>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button wire:click="$set('showPublishModal', false)" class="btn btn-sm btn-ghost text-sm">Batal</button>
                    <button wire:click="confirmPublish" class="btn btn-sm btn-success text-white text-sm font-bold active:scale-[0.98] transition-transform duration-150 ease-out">
                        Konfirmasi Live & Jadwalkan H+7
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
