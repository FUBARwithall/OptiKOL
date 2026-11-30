<div class="space-y-6">
    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 text-[11px] font-mono tracking-wider text-slate-400 uppercase">
                <span>KOL Portal / Video Submissions</span>
                <span>&middot;</span>
                <span class="font-bold text-slate-600">{{ $submissions->total() }} Submission</span>
            </div>
            <h1 class="text-2xl font-black tracking-tight text-slate-900 mt-1">
                Submit Video Draft
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Unggah tautan draf video untuk direview tim PIC Torch atau laporkan tautan postingan live setelah draft disetujui.
            </p>
        </div>

        @if($kol && $deals->isNotEmpty())
            <div class="flex items-center gap-2 self-start sm:self-auto">
                <button
                    type="button"
                    wire:click="openSubmitModal"
                    class="btn btn-primary btn-sm gap-1.5 text-xs font-semibold shadow-xs active:scale-[0.98] transition-transform duration-100 ease-out"
                >
                    <x-icon name="o-plus" class="h-4 w-4" />
                    Kirim Draft Baru
                </button>
            </div>
        @endif
    </div>

    @if(! $kol)
        <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/60 p-10 text-center space-y-2">
            <x-icon name="o-user-circle" class="mx-auto h-9 w-9 text-slate-400" />
            <h3 class="text-sm font-bold text-slate-800">Profil Kreator Belum Ditautkan</h3>
            <p class="text-xs text-slate-500 max-w-md mx-auto">
                Akun Anda belum terhubung dengan data KOL Torch. Hubungi KOL Specialist Torch agar profil Anda ditautkan.
            </p>
        </div>
    @else
        {{-- FILTER BAR --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-3.5 shadow-2xs flex items-center justify-between gap-3">
            <span class="text-xs font-semibold text-slate-600">Riwayat Submission Video Anda</span>
            <select
                wire:model.live="statusFilter"
                class="select select-bordered select-sm text-xs font-semibold text-slate-800 w-52"
            >
                <option value="all">Semua Status</option>
                <option value="pending_review">Pending Review</option>
                <option value="revision_requested">Perlu Revisi</option>
                <option value="approved">Approved</option>
                <option value="published">Published</option>
            </select>
        </div>

        {{-- SUBMISSIONS TABLE --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-2xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/75 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3 px-4 text-left">Kampanye & Versi</th>
                            <th class="py-3 px-4 text-center">Tipe</th>
                            <th class="py-3 px-4 text-center">Link Video / Live</th>
                            <th class="py-3 px-4 text-center">Catatan Review</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Aksi / Tanggal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($submissions as $sub)
                            @php
                                $statusText = match($sub->status) {
                                    'approved' => '✓ Approved',
                                    'published' => '✓ Published',
                                    'revision_requested' => '! Perlu Revisi',
                                    default => '· Pending Review',
                                };
                                $statusClass = match($sub->status) {
                                    'approved', 'published' => 'text-emerald-600 font-semibold',
                                    'revision_requested' => 'text-amber-600 font-semibold',
                                    default => 'text-slate-600 font-medium',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="py-3 px-4 text-left">
                                    <div class="font-bold text-slate-900">
                                        {{ $sub->campaignKol?->campaign?->name ?? 'Kampanye Torch' }}
                                        <span class="font-mono text-[10px] text-slate-400 font-normal ml-1">v{{ $sub->version }}</span>
                                    </div>
                                    @if($sub->caption_draft)
                                        <div class="text-[11px] text-slate-400 truncate max-w-sm mt-0.5">{{ $sub->caption_draft }}</div>
                                    @endif
                                </td>

                                <td class="py-3 px-4 text-center font-mono text-[11px] uppercase text-slate-600">
                                    {{ $sub->submission_type }}
                                </td>

                                <td class="py-3 px-4 text-center space-y-1">
                                    @if($sub->video_url)
                                        <div>
                                            <a href="{{ $sub->video_url }}" target="_blank" rel="noopener" class="text-primary hover:underline font-medium">
                                                Buka Draft &nearr;
                                            </a>
                                        </div>
                                    @endif
                                    @if($sub->live_content_url)
                                        <div>
                                            <a href="{{ $sub->live_content_url }}" target="_blank" rel="noopener" class="text-emerald-600 hover:underline font-semibold text-[11px]">
                                                Link Live &nearr;
                                            </a>
                                        </div>
                                    @endif
                                </td>

                                <td class="py-3 px-4 text-center font-mono">
                                    @if($sub->reviews->isNotEmpty())
                                        <a href="{{ route('portal.revisions') }}" class="text-amber-700 font-semibold hover:underline">
                                            {{ $sub->reviews->count() }} catatan
                                        </a>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>

                                <td class="py-3 px-4 text-center">
                                    <div class="{{ $statusClass }}">{{ $statusText }}</div>
                                    @if($sub->content?->scrape_due_at)
                                        <div class="font-mono text-[10px] text-slate-400 mt-0.5">
                                            H+7: {{ $sub->content->scrape_due_at->format('d M Y') }}
                                        </div>
                                    @endif
                                </td>

                                <td class="py-3 px-4 text-right">
                                    @if($sub->status === 'approved')
                                        <button
                                            type="button"
                                            wire:click="openPublishModal('{{ $sub->id }}')"
                                            class="btn btn-primary btn-xs text-xs font-semibold active:scale-[0.98] transition-transform duration-100 ease-out"
                                        >
                                            Lapor Link Tayang
                                        </button>
                                    @else
                                        <span class="font-mono text-[11px] text-slate-500">
                                            {{ $sub->created_at?->format('d M Y H:i') }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-xs text-slate-400">
                                    Belum ada draf video yang dikirim. Klik <strong>Kirim Draft Baru</strong> untuk memulai.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($submissions->hasPages())
                <div class="px-4 py-3 border-t border-slate-100">
                    {{ $submissions->links() }}
                </div>
            @endif
        </div>
    @endif

    {{-- MODAL SUBMIT VIDEO DRAFT --}}
    <x-modal wire:model="showSubmitModal" title="Kirim Video Draft / Konten" class="backdrop-blur-sm" box-class="max-w-lg rounded-2xl border border-slate-200/80 shadow-2xl">
        <form wire:submit.prevent="saveSubmission" class="space-y-4">
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Pilih Kampanye <span class="text-primary">*</span></label>
                <select wire:model.live="submitCampaignKolId" class="select select-bordered select-sm w-full text-xs font-semibold text-slate-800" required>
                    <option value="">-- Pilih Penugasan Kampanye --</option>
                    @foreach($deals as $deal)
                        <option value="{{ $deal->id }}">{{ $deal->campaign?->name ?? 'Kampanye Torch' }}</option>
                    @endforeach
                </select>
                @error('submitCampaignKolId') <p class="mt-1 text-[11px] text-error">{{ $message }}</p> @enderror
            </div>

            @if($availableTasks->isNotEmpty())
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Pilih Task Konten (VT)</label>
                    <select wire:model.live="submitCampaignTaskId" class="select select-bordered select-sm w-full text-xs font-semibold text-slate-800">
                        <option value="">-- Pilih Task (Opsional) --</option>
                        @foreach($availableTasks as $t)
                            <option value="{{ $t->id }}">
                                VT #{{ $t->task_number }}: {{ $t->title }} ({{ strtoupper($t->platform) }} · {{ $t->contentTypeLabel() }})
                            </option>
                        @endforeach
                    </select>
                    @error('submitCampaignTaskId') <p class="mt-1 text-[11px] text-error">{{ $message }}</p> @enderror
                </div>
            @endif

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Jenis Pengiriman</label>
                <select wire:model.live="submitSubmissionType" class="select select-bordered select-sm w-full text-xs font-semibold text-slate-800">
                    <option value="draft">Draft Review (Google Drive / Frame.io / Unlisted)</option>
                    <option value="published">Konten Live / Published</option>
                </select>
                @error('submitSubmissionType') <p class="mt-1 text-[11px] text-error">{{ $message }}</p> @enderror
            </div>

            @if($submitSubmissionType === 'published')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-xl border border-slate-200/80 bg-slate-50/70 p-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Platform Live <span class="text-primary">*</span></label>
                        <select wire:model="submitPlatform" class="select select-bordered select-sm w-full text-xs font-semibold text-slate-800">
                            <option value="tiktok">TikTok</option>
                            <option value="instagram">Instagram</option>
                            <option value="youtube">YouTube</option>
                        </select>
                        @error('submitPlatform') <p class="mt-1 text-[11px] text-error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-700">Tanggal Tayang <span class="text-primary">*</span></label>
                        <input
                            type="date"
                            wire:model="submitPublishedDate"
                            class="input input-bordered input-sm w-full text-xs font-mono text-slate-900"
                            required
                        />
                        @error('submitPublishedDate') <p class="mt-1 text-[11px] text-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            @endif

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Tautan Video <span class="text-primary">*</span></label>
                <input
                    type="url"
                    wire:model="submitVideoUrl"
                    placeholder="{{ $submitSubmissionType === 'published' ? 'https://www.tiktok.com/@username/video/...' : 'https://drive.google.com/file/d/...' }}"
                    class="input input-bordered input-sm w-full text-xs text-slate-900"
                    required
                />
                @error('submitVideoUrl') <p class="mt-1 text-[11px] text-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Draf Caption / Catatan Tambahan</label>
                <textarea
                    wire:model="submitCaptionDraft"
                    rows="3"
                    placeholder="Tulis rencana caption, hashtag, atau catatan untuk PIC Torch..."
                    class="textarea textarea-bordered w-full text-xs text-slate-900"
                ></textarea>
                @error('submitCaptionDraft') <p class="mt-1 text-[11px] text-error">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-3">
                <button type="button" wire:click="$set('showSubmitModal', false)" class="btn btn-ghost btn-sm text-xs font-semibold">
                    Batal
                </button>
                <button type="submit" class="btn btn-primary btn-sm gap-1.5 text-xs font-semibold active:scale-[0.98] transition-transform duration-100 ease-out">
                    <x-icon name="o-paper-airplane" class="h-4 w-4" />
                    Kirim Submission
                </button>
            </div>
        </form>
    </x-modal>

    {{-- MODAL LAPOR LIVE POST (APPROVED DRAFT -> H+7 TRACKER) --}}
    <x-modal wire:model="showPublishModal" title="Laporkan Tautan Konten Live" class="backdrop-blur-sm" box-class="max-w-lg rounded-2xl border border-slate-200/80 shadow-2xl">
        <form wire:submit.prevent="confirmPublish" class="space-y-4">
            <div class="rounded-xl border border-slate-200/80 bg-slate-50 p-3 text-xs">
                <div class="text-[10px] font-mono uppercase tracking-wider text-slate-400">Kampanye & Versi Draft</div>
                <div class="font-bold text-slate-900 mt-0.5">{{ $publishCampaignLabel }}</div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Platform <span class="text-primary">*</span></label>
                    <select wire:model="publishPlatform" class="select select-bordered select-sm w-full text-xs font-semibold text-slate-800" required>
                        <option value="tiktok">TikTok</option>
                        <option value="instagram">Instagram</option>
                        <option value="youtube">YouTube</option>
                    </select>
                    @error('publishPlatform') <p class="mt-1 text-[11px] text-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-700">Tanggal Tayang (T0) <span class="text-primary">*</span></label>
                    <input
                        type="date"
                        wire:model="publishDate"
                        class="input input-bordered input-sm w-full text-xs font-mono text-slate-900"
                        required
                    />
                    @error('publishDate') <p class="mt-1 text-[11px] text-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-700">Tautan Postingan Live <span class="text-primary">*</span></label>
                <input
                    type="url"
                    wire:model="publishLiveUrl"
                    placeholder="https://www.tiktok.com/@username/video/..."
                    class="input input-bordered input-sm w-full text-xs text-slate-900"
                    required
                />
                <p class="mt-1 text-[11px] text-slate-400">
                    Setelah dikirim, sistem Torch akan menjadwalkan evaluasi performa otomatis pada H+7 setelah tanggal tayang.
                </p>
                @error('publishLiveUrl') <p class="mt-1 text-[11px] text-error">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-slate-100 pt-3">
                <button type="button" wire:click="$set('showPublishModal', false)" class="btn btn-ghost btn-sm text-xs font-semibold">
                    Batal
                </button>
                <button type="submit" class="btn btn-primary btn-sm gap-1.5 text-xs font-semibold active:scale-[0.98] transition-transform duration-100 ease-out">
                    <x-icon name="o-check-circle" class="h-4 w-4" />
                    Simpan Link Live
                </button>
            </div>
        </form>
    </x-modal>
</div>
