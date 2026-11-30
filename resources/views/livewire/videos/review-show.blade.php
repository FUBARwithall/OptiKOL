<div
    class="space-y-6"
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
    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-4 border-b border-slate-200">
        <div class="space-y-1">
            <a href="{{ route('videos.reviews') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 hover:text-slate-900 transition-colors duration-150">
                <span>&larr;</span>
                <span>Daftar Draft</span>
            </a>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                Review: {{ $submission->campaignKol?->kol?->name ?? 'Kreator' }}
            </h1>
            <p class="text-xs text-slate-500">
                {{ $submission->campaignKol?->campaign?->name ?? 'Kampanye Torch' }}
                <span class="mx-1.5 text-slate-300">&middot;</span>
                <span class="font-mono text-slate-700">v{{ $submission->version }}</span>
                <span class="mx-1.5 text-slate-300">&middot;</span>
                <span>Oleh {{ $submission->submitter?->name ?? 'Kreator' }}</span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
            @if($submission->video_url)
                <a
                    href="{{ $submission->video_url }}"
                    target="_blank"
                    rel="noopener"
                    class="btn btn-sm btn-ghost border border-slate-300 text-xs font-medium text-slate-700 active:scale-[0.97] transition-transform duration-150 ease-out"
                >
                    Buka Tab Baru &nearr;
                </a>
            @endif
            <button
                type="button"
                wire:click="confirmDeleteSubmission"
                class="btn btn-sm btn-ghost border border-slate-300 text-xs font-medium text-rose-700 hover:bg-rose-50 active:scale-[0.97] transition-transform duration-150 ease-out"
            >
                Hapus Draft
            </button>
        </div>
    </div>

    {{-- WORKSPACE: VIDEO ARTIFACT (LEFT) + REVIEW RAIL (RIGHT) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- LEFT (7 Cols): PRIMARY ARTIFACT & CAPTION --}}
        <div class="lg:col-span-7 space-y-5">
            <div class="rounded-xl border border-slate-200 bg-white overflow-hidden" wire:key="miniplayer-{{ $submission->id }}">
                @if($embed['type'] === 'video')
                    <div class="aspect-video w-full bg-slate-950">
                        <video
                            x-ref="draftVideo"
                            src="{{ $embed['src'] }}"
                            controls
                            preload="metadata"
                            class="w-full h-full object-contain"
                        ></video>
                    </div>
                @elseif($embed['type'] === 'iframe')
                    <div class="aspect-video w-full bg-slate-100">
                        <iframe
                            src="{{ $embed['src'] }}"
                            allow="autoplay; encrypted-media; fullscreen"
                            allowfullscreen
                            class="w-full h-full border-0"
                        ></iframe>
                    </div>
                @else
                    <div class="aspect-video w-full bg-slate-50 flex flex-col items-center justify-center p-6 text-center space-y-2.5">
                        <p class="text-xs text-slate-500">Preview embed tidak tersedia untuk domain tautan ini.</p>
                        <a
                            href="{{ $submission->video_url }}"
                            target="_blank"
                            rel="noopener"
                            class="btn btn-sm btn-primary text-xs font-medium active:scale-[0.97] transition-transform duration-150 ease-out"
                        >
                            Buka Video di Tab Baru &nearr;
                        </a>
                    </div>
                @endif

                <div class="px-4 py-2.5 border-t border-slate-200 bg-slate-50/70 flex items-center justify-between gap-3 text-[11px]">
                    <span class="font-medium text-slate-600 shrink-0">{{ $embed['provider'] }}</span>
                    <span class="font-mono text-slate-400 truncate select-all" title="{{ $submission->video_url }}">{{ $submission->video_url }}</span>
                </div>
            </div>

            @if($submission->caption_draft)
                <div class="rounded-xl border border-slate-200 bg-white p-4 space-y-1.5">
                    <h2 class="text-xs font-semibold text-slate-900">Draft Caption &amp; Hashtag</h2>
                    <p class="text-xs text-slate-600 whitespace-pre-wrap leading-relaxed max-w-[70ch]">{{ $submission->caption_draft }}</p>
                </div>
            @endif
        </div>

        {{-- RIGHT (5 Cols): UNIFIED REVIEW RAIL --}}
        <div class="lg:col-span-5 rounded-xl border border-slate-200 bg-white divide-y divide-slate-200">
            {{-- 1. DECISION BAR --}}
            @php
                $statusText = match($submission->status) {
                    'approved' => '✓ Disetujui',
                    'published' => '✓ Live Publik',
                    'revision_requested' => '! Perlu Revisi',
                    default => '· Menunggu Review',
                };
                $statusClass = match($submission->status) {
                    'approved', 'published' => 'text-emerald-700',
                    'revision_requested' => 'text-rose-700',
                    default => 'text-amber-700',
                };
            @endphp
            <div class="p-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <span class="text-[11px] font-medium text-slate-500 block">Status Draft</span>
                    <span class="text-sm font-bold {{ $statusClass }}">{{ $statusText }}</span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if(! in_array($submission->status, ['approved', 'published'], true))
                        <button
                            type="button"
                            wire:click="updateSubmissionStatus('approved')"
                            @disabled($unresolvedCount > 0)
                            title="{{ $unresolvedCount > 0 ? 'Selesaikan semua catatan revisi terlebih dahulu' : 'Setujui draft ini' }}"
                            class="btn btn-sm bg-emerald-600 hover:bg-emerald-700 text-white border-0 text-xs font-medium active:scale-[0.97] transition-transform duration-150 ease-out disabled:bg-slate-100 disabled:text-slate-400 disabled:border disabled:border-slate-200 disabled:cursor-not-allowed"
                        >
                            Setujui
                        </button>
                    @endif

                    @if(! in_array($submission->status, ['revision_requested', 'published'], true))
                        <button
                            type="button"
                            wire:click="updateSubmissionStatus('revision_requested')"
                            class="btn btn-sm btn-ghost border border-slate-300 text-rose-700 hover:bg-rose-50 text-xs font-medium active:scale-[0.97] transition-transform duration-150 ease-out"
                        >
                            Minta Revisi
                        </button>
                    @endif

                    @if($submission->status === 'approved' && ! $submission->live_content_url)
                        <button
                            type="button"
                            wire:click="openPublishModal"
                            class="btn btn-sm btn-primary text-xs font-medium active:scale-[0.97] transition-transform duration-150 ease-out"
                        >
                            Jadwalkan Live
                        </button>
                    @endif
                </div>
            </div>

            {{-- 2. ADD TIMESTAMP NOTE FORM (Only shown when status is revision_requested) --}}
            @if($canAddRevision)
            <div class="p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-semibold text-slate-900">Beri Catatan Revisi</h2>
                    @if($embed['type'] === 'video')
                        <button
                            type="button"
                            @click="captureTimestamp()"
                            class="text-[11px] font-mono font-semibold text-primary hover:underline"
                        >
                            Capture Detik
                        </button>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="text-[11px] font-medium text-slate-600">Timestamp</label>
                        <input
                            type="text"
                            inputmode="numeric"
                            maxlength="8"
                            wire:model="newTimestamp"
                            @input="$el.value = $el.value.replace(/[^0-9:]/g, '')"
                            placeholder="00:24"
                            class="input input-bordered input-sm w-full font-mono text-xs mt-1 text-slate-900"
                        />
                        @error('newTimestamp') <span class="text-rose-600 text-[11px] mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="text-[11px] font-medium text-slate-600">Kategori</label>
                        <select wire:model="newFeedbackType" class="select select-bordered select-sm w-full text-xs mt-1 text-slate-800">
                            <option value="fix">Perbaikan / Edit (Fix)</option>
                            <option value="compliance">Kepatuhan Brief</option>
                            <option value="visual">Visual &amp; Angle Produk</option>
                            <option value="audio">Audio / Musik / VO</option>
                            <option value="retake">Retake Scene</option>
                            <option value="general">Catatan Umum</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="text-[11px] font-medium text-slate-600">Catatan</label>
                    <textarea
                        x-ref="notesInput"
                        wire:model="newNotes"
                        rows="3"
                        placeholder="Jelaskan bagian yang perlu disesuaikan kreator..."
                        class="textarea textarea-bordered textarea-sm w-full text-xs mt-1 text-slate-900"
                    ></textarea>
                    @error('newNotes') <span class="text-rose-600 text-[11px] mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div class="flex justify-end">
                    <button
                        type="button"
                        wire:click="addReviewNote"
                        class="btn btn-primary btn-sm text-xs font-medium active:scale-[0.97] transition-transform duration-150 ease-out"
                    >
                        Simpan Catatan
                    </button>
                </div>
            </div>
            @endif

            {{-- 3. TIMESTAMPED REVISION TIMELINE --}}
            <div>
                <div class="px-4 py-3 bg-slate-50/70 flex items-center justify-between">
                    <h3 class="text-xs font-semibold text-slate-900">
                        Catatan Timestamped <span class="font-mono text-slate-400 font-normal">({{ $submission->reviews->count() }})</span>
                    </h3>
                    <span class="text-[11px] text-slate-400">Centang jika selesai</span>
                </div>

                <div class="divide-y divide-slate-100 max-h-[360px] overflow-y-auto">
                    @forelse($submission->reviews as $rev)
                        <div class="p-3.5 transition-colors {{ $rev->is_resolved ? 'bg-slate-50/60 opacity-60' : 'hover:bg-slate-50/40' }}">
                            <div class="flex items-start gap-2.5">
                                <input
                                    type="checkbox"
                                    {{ $rev->is_resolved ? 'checked' : '' }}
                                    wire:click="toggleResolve('{{ $rev->id }}')"
                                    class="checkbox checkbox-sm checkbox-primary mt-0.5"
                                />
                                <div class="space-y-1 min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2 text-[11px] font-mono">
                                        @if($rev->timestamp_marker)
                                            @if($embed['type'] === 'video')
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
                                        <button
                                            type="button"
                                            wire:click="confirmDeleteReview('{{ $rev->id }}')"
                                            class="ml-auto text-[11px] font-sans font-medium text-slate-400 hover:text-rose-600 transition-colors"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                    <p class="text-xs text-slate-700 leading-relaxed {{ $rev->is_resolved ? 'line-through text-slate-400' : '' }}">
                                        {{ $rev->notes }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 text-center text-xs text-slate-400">
                            Belum ada catatan revisi pada versi draft ini.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL PUBLISH LIVE --}}
    <x-modal wire:model="showPublishModal" title="Jadwalkan Tracking H+7 (Live Post)" class="backdrop-blur-sm" box-class="max-w-md rounded-2xl border border-slate-200/80 shadow-2xl">
        <form wire:submit.prevent="confirmPublish" class="space-y-4">
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Platform Live</label>
                <select wire:model="publishPlatform" class="select select-bordered select-sm w-full text-xs font-semibold text-slate-800">
                    <option value="tiktok">TikTok</option>
                    <option value="instagram">Instagram</option>
                    <option value="youtube">YouTube</option>
                </select>
                @error('publishPlatform') <p class="mt-1 text-[11px] text-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Tanggal Tayang (T0)</label>
                <input type="date" wire:model="publishDate" class="input input-bordered input-sm w-full font-mono text-xs" required />
                @error('publishDate') <p class="mt-1 text-[11px] text-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Tautan Postingan Live</label>
                <input type="url" wire:model="publishLiveUrl" placeholder="https://www.tiktok.com/@username/video/..." class="input input-bordered input-sm w-full text-xs" required />
                @error('publishLiveUrl') <p class="mt-1 text-[11px] text-error">{{ $message }}</p> @enderror
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" wire:click="$set('showPublishModal', false)" class="btn btn-ghost btn-sm text-xs font-semibold">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm text-xs font-semibold">Simpan &amp; Jadwalkan H+7</button>
            </div>
        </form>
    </x-modal>

    {{-- MODAL KONFIRMASI HAPUS CATATAN --}}
    <x-modal wire:model="showDeleteReviewModal" title="Hapus Catatan Revisi?" class="backdrop-blur-sm" box-class="max-w-sm rounded-2xl border border-slate-200/80 shadow-2xl">
        <div class="space-y-4">
            <p class="text-xs text-slate-600 leading-relaxed">
                Catatan revisi ini akan dihapus secara permanen dari riwayat draft.
            </p>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" wire:click="$set('showDeleteReviewModal', false)" class="btn btn-ghost btn-sm text-xs font-semibold">Batal</button>
                <button type="button" wire:click="deleteReview" class="btn btn-error btn-sm text-xs font-semibold text-white">Ya, Hapus</button>
            </div>
        </div>
    </x-modal>

    {{-- MODAL KONFIRMASI HAPUS DRAFT --}}
    <x-modal wire:model="showDeleteSubmissionModal" title="Hapus Draft Video?" class="backdrop-blur-sm" box-class="max-w-sm rounded-2xl border border-slate-200/80 shadow-2xl">
        <div class="space-y-4">
            <p class="text-xs text-slate-600 leading-relaxed">
                Draft <strong class="text-slate-900">v{{ $submission->version }}</strong> beserta seluruh catatan revisinya akan dihapus permanen.
            </p>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" wire:click="$set('showDeleteSubmissionModal', false)" class="btn btn-ghost btn-sm text-xs font-semibold">Batal</button>
                <button type="button" wire:click="deleteSubmission" class="btn btn-error btn-sm text-xs font-semibold text-white">Ya, Hapus Draft</button>
            </div>
        </div>
    </x-modal>
</div>
