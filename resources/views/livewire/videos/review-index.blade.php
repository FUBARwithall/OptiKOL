<div class="space-y-6">
    {{-- HEADER & ACTIONS --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 text-[11px] font-mono tracking-wider text-slate-400 uppercase">
                <span>Post-Deal Workflow / Video Review</span>
                <span>&middot;</span>
                <span class="font-bold text-slate-600">{{ $totalSubmissions }} Submisi</span>
            </div>
            <h1 class="text-2xl font-black tracking-tight text-slate-900 mt-1">
                Review Draft Video KOL
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Evaluasi draf video dari kreator, berikan revisi berbasis penanda detik (timestamp), dan setujui untuk jadwal penayangan.
            </p>
        </div>

        <div class="flex items-center gap-2.5 self-start sm:self-auto">
            <x-button label="Submit Draft Baru" icon="o-arrow-up-tray" class="btn-primary btn-sm font-semibold shadow-xs active:scale-[0.98] transition-transform duration-150 ease-out" wire:click="openSubmitModal" />
        </div>
    </div>

    {{-- KPI METRICS CARDS --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <x-stat-card label="Total Draf" :value="number_format($totalSubmissions)" sub="Semua versi submisi" />
        <x-stat-card label="Menunggu Review" :value="number_format($pendingReviews)" sub="Perlu tindakan tim Torch" />
        <x-stat-card label="Perlu Revisi" :value="number_format($revisionRequests)" sub="Proses perbaikan kreator" />
        <x-stat-card label="Disetujui / Live" :value="number_format($approvedCount + $publishedCount)" :sub="$publishedCount . ' tayang di publik'" />
    </div>

    {{-- FILTER BAR --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
        <div class="flex flex-col sm:flex-row items-center gap-3">
            <div class="relative w-full sm:flex-1">
                <x-icon name="o-magnifying-glass" class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama KOL, campaign, atau draft caption..."
                    class="input input-bordered input-sm w-full pl-9 text-xs"
                />
            </div>

            <div class="flex items-center gap-2 w-full sm:w-auto">
                <select wire:model.live="statusFilter" class="select select-bordered select-sm text-xs">
                    <option value="all">Semua Status Review</option>
                    <option value="pending_review">Menunggu Review</option>
                    <option value="revision_requested">Perlu Revisi</option>
                    <option value="approved">Disetujui (Approved)</option>
                    <option value="published">Tayang (Published)</option>
                </select>

                <select wire:model.live="submissionTypeFilter" class="select select-bordered select-sm text-xs">
                    <option value="all">Semua Tipe</option>
                    <option value="draft">Draft Video</option>
                    <option value="published">Live Link</option>
                </select>
            </div>
        </div>
    </div>

    {{-- DATA TABLE (Mengikuti Standar AGENTS.md: Kiri - Tengah - Kanan) --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table w-full text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200/80 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                        {{-- Kolom Pertama: text-left --}}
                        <th class="py-3.5 px-4 text-left">KOL & Campaign</th>
                        {{-- Kolom Tengah: text-center --}}
                        <th class="py-3.5 px-3 text-center">Versi</th>
                        <th class="py-3.5 px-3 text-center">Tautan Draft / Video</th>
                        <th class="py-3.5 px-3 text-center">Status Review</th>
                        <th class="py-3.5 px-3 text-center">Catatan Revisi</th>
                        <th class="py-3.5 px-3 text-center">Waktu Kirim</th>
                        {{-- Kolom Terakhir: text-right --}}
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($submissions as $sub)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            {{-- KOL & Campaign (Kiri) --}}
                            <td class="py-3 px-4 text-left">
                                <div class="font-bold text-slate-900 text-sm">
                                    {{ $sub->campaignKol?->kol?->name ?? 'KOL Belum Terdaftar' }}
                                </div>
                                <div class="text-[11px] text-slate-500 flex flex-wrap items-center gap-1.5 mt-0.5">
                                    <span class="font-medium text-primary">{{ $sub->campaignKol?->campaign?->name ?? 'Non-Campaign' }}</span>
                                    @if($sub->campaignTask)
                                        <span>•</span>
                                        <span class="font-mono font-semibold text-indigo-700">VT #{{ $sub->campaignTask->task_number }} · {{ $sub->campaignTask->title }}</span>
                                    @endif
                                    <span>•</span>
                                    <span class="font-mono text-slate-400">@ {{ $sub->campaignKol?->kol?->username ?? '-' }}</span>
                                </div>
                            </td>

                            {{-- Versi (Tengah) --}}
                            <td class="py-3 px-3 text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-mono font-bold bg-slate-100 text-slate-700 border border-slate-200/70">
                                    v{{ $sub->version }}
                                </span>
                            </td>

                            {{-- Tautan Video (Tengah) --}}
                            <td class="py-3 px-3 text-center">
                                @if($sub->video_url)
                                    <a
                                        href="{{ route('videos.reviews.show', $sub->id) }}"
                                        class="inline-flex items-center gap-1 text-primary hover:underline font-semibold text-xs"
                                    >
                                        <x-icon name="o-play-circle" class="w-3.5 h-3.5" />
                                        <span>Review Draft</span>
                                    </a>
                                @else
                                    <span class="text-slate-300">-</span>
                                @endif

                                @if($sub->live_content_url)
                                    <div class="mt-1">
                                        <a href="{{ $sub->live_content_url }}" target="_blank" class="inline-flex items-center gap-1 text-emerald-600 hover:underline font-bold text-[11px]">
                                            <x-icon name="o-link" class="w-3 h-3" />
                                            <span>Link Publik Live</span>
                                        </a>
                                    </div>
                                @endif
                            </td>

                            {{-- Status Review (Tengah - Plain Typography & Glyph) --}}
                            <td class="py-3 px-3 text-center whitespace-nowrap text-xs">
                                @if($sub->status === 'pending_review')
                                    <span class="font-medium text-amber-600">· Menunggu Review</span>
                                @elseif($sub->status === 'revision_requested')
                                    <span class="font-medium text-rose-600">! Perlu Revisi</span>
                                @elseif($sub->status === 'approved')
                                    <span class="font-semibold text-emerald-600">✓ Disetujui</span>
                                @elseif($sub->status === 'published')
                                    <span class="font-semibold text-sky-600">✓ Live Publik</span>
                                @else
                                    <span class="text-slate-400 font-mono">{{ $sub->status }}</span>
                                @endif
                            </td>

                            {{-- Catatan Revisi (Tengah) --}}
                            <td class="py-3 px-3 text-center">
                                @php
                                    $unresolved = $sub->reviews->where('is_resolved', false)->count();
                                    $totalRev = $sub->reviews->count();
                                @endphp
                                @if($totalRev > 0)
                                    <span class="inline-flex items-center gap-1 font-mono text-xs {{ $unresolved > 0 ? 'text-rose-600 font-bold' : 'text-emerald-600' }}">
                                        {{ $totalRev - $unresolved }}/{{ $totalRev }} Selesai
                                    </span>
                                @else
                                    <span class="text-slate-400 text-[11px]">Belum ada catatan</span>
                                @endif
                            </td>

                            {{-- Waktu Kirim (Tengah) --}}
                            <td class="py-3 px-3 text-center text-slate-500 font-mono text-[11px]">
                                {{ $sub->created_at ? $sub->created_at->format('d M Y, H:i') : '-' }}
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
                                            <a
                                                href="{{ route('videos.reviews.show', $sub->id) }}"
                                                class="hover:text-primary text-slate-700"
                                            >
                                                <x-icon name="o-pencil-square" class="w-3.5 h-3.5 text-primary" />
                                                Buka Review
                                            </a>
                                        </li>
                                        @if($sub->status === 'approved' && ! $sub->live_content_url)
                                            <li>
                                                <button
                                                    type="button"
                                                    wire:click="openPublishModal('{{ $sub->id }}')"
                                                    class="hover:text-emerald-700 text-slate-700"
                                                >
                                                    <x-icon name="o-check" class="w-3.5 h-3.5 text-emerald-600" />
                                                    Tandai Live Publik
                                                </button>
                                            </li>
                                        @endif
                                        @if($sub->draft_video_url)
                                            <li>
                                                <a
                                                    href="{{ $sub->draft_video_url }}"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="hover:text-primary text-slate-700"
                                                >
                                                    <x-icon name="o-arrow-top-right-on-square" class="w-3.5 h-3.5 text-slate-400" />
                                                    Lihat Video Draft
                                                </a>
                                            </li>
                                        @endif
                                        <div class="divider my-1"></div>
                                        <li>
                                            <button
                                                type="button"
                                                wire:click="confirmDeleteSubmission('{{ $sub->id }}')"
                                                class="hover:bg-rose-50 text-rose-600 hover:text-rose-700"
                                            >
                                                <x-icon name="o-trash" class="w-3.5 h-3.5" />
                                                Hapus Draft
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                <div class="max-w-xs mx-auto space-y-2">
                                    <div class="h-10 w-10 mx-auto rounded-full bg-slate-100 flex items-center justify-center text-slate-400">
                                        <x-icon name="o-video-camera-slash" class="w-5 h-5" />
                                    </div>
                                    <p class="font-bold text-slate-700">Belum Ada Pengajuan Video</p>
                                    <p class="text-xs text-slate-500">KOL dapat mengajukan tautan draft video atau tim Torch dapat menginputkannya secara manual.</p>
                                    <div class="pt-2">
                                        <button wire:click="openSubmitModal" class="btn btn-primary btn-xs">Submit Draft Sekarang</button>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($submissions->hasPages())
            <div class="p-3 border-t border-slate-100">
                {{ $submissions->links() }}
            </div>
        @endif
    </div>

    {{-- MODAL KONFIRMASI HAPUS DRAFT --}}
    <x-modal wire:model="showDeleteModal" title="Hapus Draft Video?" class="backdrop-blur-sm" box-class="max-w-sm rounded-2xl border border-slate-200/80 shadow-2xl">
        <div class="space-y-4">
            <p class="text-xs text-slate-600 leading-relaxed">
                Draft <strong class="text-slate-900">{{ $deletingSubmissionLabel }}</strong> beserta seluruh catatan revisinya akan dihapus permanen.
            </p>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" wire:click="$set('showDeleteModal', false)" class="btn btn-ghost btn-sm text-xs font-semibold">Batal</button>
                <button type="button" wire:click="deleteSubmission" class="btn btn-error btn-sm text-xs font-semibold text-white">Ya, Hapus Draft</button>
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
                        <span class="text-xs font-mono font-bold text-primary">v{{ $activeSubmission->version }}</span>
                        <span class="text-xs text-slate-300">•</span>
                        <h2 class="text-base font-black text-slate-900">
                            Review: {{ $activeSubmission->campaignKol?->kol?->name }}
                        </h2>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ $activeSubmission->campaignKol?->campaign?->name }} — diajukan oleh {{ $activeSubmission->submitter?->name ?? 'Kreator' }}
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    <a href="{{ $activeSubmission->video_url }}" target="_blank" rel="noopener" class="btn btn-xs btn-ghost border border-slate-300 text-slate-700 font-semibold">
                        Buka Tab Baru &nearr;
                    </a>
                    <button wire:click="closeReview" class="btn btn-sm btn-ghost border border-slate-200 text-slate-600 gap-1 text-xs font-semibold">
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
                                <span class="text-xs font-bold text-slate-800">
                                    Miniplayer Draft <span class="font-mono text-[10px] font-normal text-slate-400">· {{ $activeEmbed['provider'] }}</span>
                                </span>
                                <span class="text-[11px] font-mono text-slate-400 truncate max-w-md">{{ $activeSubmission->video_url }}</span>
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
                                        <p class="text-xs text-slate-300">Preview embed tidak tersedia untuk domain tautan ini.</p>
                                        <a href="{{ $activeSubmission->video_url }}" target="_blank" rel="noopener" class="btn btn-primary btn-xs text-xs font-semibold">
                                            Buka Video di Tab Baru &nearr;
                                        </a>
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- Draft Caption --}}
                        @if($activeSubmission->caption_draft)
                            <div class="rounded-xl border border-slate-200/90 bg-white p-4 space-y-2">
                                <span class="text-xs font-bold text-slate-800">Draft Caption & Hashtag</span>
                                <div class="p-3 bg-slate-50 border border-slate-200/60 rounded-lg text-xs text-slate-700 whitespace-pre-wrap leading-relaxed">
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
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Status Saat Ini</span>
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
                                <span class="text-xs font-bold text-slate-900">Beri Catatan / Revisi Baru</span>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <div class="flex items-center justify-between">
                                            <label class="text-[10px] font-bold uppercase text-slate-500">Detik / Menit</label>
                                            @if($activeEmbed['type'] === 'video')
                                                <button
                                                    type="button"
                                                    @click="captureTimestamp()"
                                                    class="text-[10px] font-mono font-semibold text-primary hover:underline"
                                                >
                                                    Capture Detik
                                                </button>
                                            @endif
                                        </div>
                                        <input
                                            type="text"
                                            wire:model="newTimestamp"
                                            placeholder="Contoh: 00:24"
                                            class="input input-bordered input-sm w-full font-mono text-xs mt-1"
                                        />
                                    </div>
                                    <div>
                                        <label class="text-[10px] font-bold uppercase text-slate-500">Kategori Feedback</label>
                                        <select wire:model="newFeedbackType" class="select select-bordered select-sm w-full text-xs mt-1">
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
                                    <label class="text-[10px] font-bold uppercase text-slate-500">Uraian Catatan Revisi</label>
                                    <textarea
                                        x-ref="notesInput"
                                        wire:model="newNotes"
                                        rows="3"
                                        placeholder="Jelaskan bagian mana yang perlu disesuaikan oleh kreator..."
                                        class="textarea textarea-bordered textarea-sm w-full text-xs mt-1"
                                    ></textarea>
                                    @error('newNotes') <span class="text-rose-500 text-[10px]">{{ $message }}</span> @enderror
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
                                        <span class="font-mono text-xs text-slate-500">({{ $activeSubmission->reviews->count() }})</span>
                                    </h3>
                                    <span class="text-[11px] text-slate-400">Centang jika revisi sudah diperbaiki</span>
                                </div>

                                <div class="space-y-2">
                                    @forelse($activeSubmission->reviews as $rev)
                                        <div class="rounded-xl border p-3.5 transition-all {{ $rev->is_resolved ? 'bg-slate-50/80 border-slate-200 opacity-60' : 'bg-white border-slate-200 shadow-2xs' }}">
                                            <div class="flex items-start gap-2.5">
                                                <input
                                                    type="checkbox"
                                                    {{ $rev->is_resolved ? 'checked' : '' }}
                                                    wire:click="toggleResolve('{{ $rev->id }}')"
                                                    class="checkbox checkbox-sm checkbox-primary mt-0.5"
                                                />
                                                <div class="space-y-1 min-w-0 flex-1">
                                                    <div class="flex flex-wrap items-center gap-2 text-[10px] font-mono">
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
                                                    <p class="text-xs text-slate-800 leading-normal {{ $rev->is_resolved ? 'line-through text-slate-400' : '' }}">
                                                        {{ $rev->notes }}
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="p-6 text-center border border-dashed border-slate-200 rounded-xl text-slate-400 text-xs">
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
                    <div>
                        <label class="text-xs font-bold text-slate-700">Pilih Penugasan Campaign & KOL</label>
                        <select wire:model.live="submitCampaignKolId" class="select select-bordered select-sm w-full text-xs mt-1">
                            <option value="">-- Pilih Campaign & KOL --</option>
                            @foreach($availableDeals as $deal)
                                <option value="{{ $deal->id }}">
                                    {{ $deal->campaign?->name }} — {{ $deal->kol?->name }} (@ {{ $deal->kol?->username }})
                                </option>
                            @endforeach
                        </select>
                        @error('submitCampaignKolId') <span class="text-rose-500 text-[10px]">{{ $message }}</span> @enderror
                    </div>

                    @if($availableTasksForDeal->isNotEmpty())
                        <div>
                            <label class="text-xs font-bold text-slate-700">Pilih Task Konten (VT)</label>
                            <select wire:model="submitCampaignTaskId" class="select select-bordered select-sm w-full text-xs mt-1">
                                <option value="">-- Pilih Task (Opsional) --</option>
                                @foreach($availableTasksForDeal as $t)
                                    <option value="{{ $t->id }}">
                                        VT #{{ $t->task_number }}: {{ $t->title }} ({{ strtoupper($t->platform) }} · {{ $t->contentTypeLabel() }})
                                    </option>
                                @endforeach
                            </select>
                            @error('submitCampaignTaskId') <span class="text-rose-500 text-[10px]">{{ $message }}</span> @enderror
                        </div>
                    @endif

                    <div>
                        <label class="text-xs font-bold text-slate-700">Tautan Draft Video (Google Drive / Loom)</label>
                        <input
                            type="url"
                            wire:model="submitVideoUrl"
                            placeholder="https://drive.google.com/... atau https://loom.com/share/..."
                            class="input input-bordered input-sm w-full text-xs mt-1 font-mono"
                        />
                        @error('submitVideoUrl') <span class="text-rose-500 text-[10px]">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="text-xs font-bold text-slate-700">Rencana Caption & Tagar (Opsional)</label>
                        <textarea
                            wire:model="submitCaptionDraft"
                            rows="3"
                            placeholder="Tuliskan draft caption yang akan diupload bersama video..."
                            class="textarea textarea-bordered textarea-sm w-full text-xs mt-1"
                        ></textarea>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button wire:click="$set('showSubmitModal', false)" class="btn btn-sm btn-ghost text-xs">Batal</button>
                    <button wire:click="saveDraftSubmission" class="btn btn-sm btn-primary text-xs font-bold active:scale-[0.98] transition-transform duration-150 ease-out">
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
                        <p class="text-[11px] text-slate-500">Mulai pemantauan performa otomatis 7 hari setelah tayang.</p>
                    </div>
                    <button wire:click="$set('showPublishModal', false)" class="btn btn-xs btn-circle btn-ghost text-slate-400">✕</button>
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="text-xs font-bold text-slate-700">Platform Publikasi</label>
                        <select wire:model="publishPlatform" class="select select-bordered select-sm w-full text-xs mt-1">
                            <option value="tiktok">TikTok</option>
                            <option value="instagram">Instagram Reels</option>
                            <option value="youtube">YouTube Shorts / Video</option>
                        </select>
                    </div>

                    <div>
                        <label class="text-xs font-bold text-slate-700">Tautan Konten Publik (Live URL)</label>
                        <input
                            type="url"
                            wire:model="publishLiveUrl"
                            placeholder="https://www.tiktok.com/@kreator/video/..."
                            class="input input-bordered input-sm w-full text-xs mt-1 font-mono"
                        />
                        @error('publishLiveUrl') <span class="text-rose-500 text-[10px]">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="text-xs font-bold text-slate-700">Tanggal Tayang (T0)</label>
                        <input
                            type="date"
                            wire:model="publishDate"
                            class="input input-bordered input-sm w-full text-xs mt-1"
                        />
                        @error('publishDate') <span class="text-rose-500 text-[10px]">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button wire:click="$set('showPublishModal', false)" class="btn btn-sm btn-ghost text-xs">Batal</button>
                    <button wire:click="confirmPublish" class="btn btn-sm btn-success text-white text-xs font-bold active:scale-[0.98] transition-transform duration-150 ease-out">
                        Konfirmasi Live & Jadwalkan H+7
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
