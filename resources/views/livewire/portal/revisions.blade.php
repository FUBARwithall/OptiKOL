<div class="space-y-6">
    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 text-[11px] font-mono tracking-wider text-slate-400 uppercase">
                <span>KOL Portal / Revision Notes</span>
                <span>&middot;</span>
                <span class="font-bold text-slate-600">{{ $unresolvedCount }} Belum Selesai</span>
            </div>
            <h1 class="text-2xl font-black tracking-tight text-slate-900 mt-1">
                Revision Notes
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Daftar masukan, timestamp revisi, dan catatan penyesuaian dari tim PIC Torch untuk video draft Anda.
            </p>
        </div>

        <div class="flex items-center gap-2 self-start sm:self-auto">
            <a
                href="{{ route('portal.submissions') }}"
                class="btn btn-primary btn-sm gap-1.5 text-xs font-semibold shadow-xs active:scale-[0.98] transition-transform duration-100 ease-out"
            >
                <x-icon name="o-arrow-up-tray" class="h-4 w-4" />
                Upload Versi Revisi
            </a>
        </div>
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
        {{-- SUMMARY STAT CARDS --}}
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-2 max-w-xl">
            <x-stat-card label="Perlu Ditindaklanjuti" :value="number_format($unresolvedCount)" sub="Catatan revisi aktif" />
            <x-stat-card label="Sudah Diselesaikan" :value="number_format($resolvedCount)" sub="Revisi ditandai selesai oleh PIC" />
        </div>

        {{-- FILTER BAR --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white p-3.5 shadow-2xs flex items-center justify-between gap-3">
            <span class="text-xs font-semibold text-slate-600">Filter Catatan Review</span>
            <select
                wire:model.live="resolvedFilter"
                class="select select-bordered select-sm text-xs font-semibold text-slate-800 w-52"
            >
                <option value="unresolved">Belum Selesai ({{ $unresolvedCount }})</option>
                <option value="resolved">Sudah Selesai ({{ $resolvedCount }})</option>
                <option value="all">Semua Catatan</option>
            </select>
        </div>

        {{-- REVISION NOTES LIST --}}
        <div class="rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-2xs">
            @if($reviews->isEmpty())
                <div class="py-12 text-center text-xs text-slate-400">
                    Tidak ada catatan revisi pada kategori ini.
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach($reviews as $rev)
                        @php
                            $sub = $rev->submission;
                            $deal = $sub?->campaignKol;
                        @endphp
                        <div class="p-4 sm:p-5 hover:bg-slate-50/50 transition-colors flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                            <div class="space-y-1.5">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="font-bold text-slate-900">{{ $deal?->campaign?->name ?? 'Kampanye Torch' }}</span>
                                    <span class="font-mono text-[10px] text-slate-400">· Draft v{{ $sub?->version ?? 1 }}</span>
                                    @if($rev->timestamp_marker)
                                        <span class="font-mono text-[11px] font-bold text-amber-700">[@ {{ $rev->timestamp_marker }}]</span>
                                    @endif
                                    <span class="font-mono text-[10px] uppercase text-slate-500">· {{ $rev->feedback_type }}</span>
                                </div>

                                <p class="text-xs text-slate-700 leading-relaxed">{{ $rev->notes }}</p>

                                <div class="text-[11px] font-mono text-slate-400">
                                    Reviewer: {{ $rev->reviewer?->name ?? 'PIC Torch' }} · {{ $rev->created_at?->format('d M Y H:i') }}
                                </div>
                            </div>

                            <div class="flex items-center gap-3 shrink-0">
                                <span class="text-xs font-semibold {{ $rev->is_resolved ? 'text-emerald-600' : 'text-amber-600' }}">
                                    {{ $rev->is_resolved ? '✓ Selesai' : '! Perlu Revisi' }}
                                </span>

                                @if(! $rev->is_resolved && $deal)
                                    <a
                                        href="{{ route('portal.submissions', ['campaignKolId' => $deal->id]) }}"
                                        class="btn btn-outline btn-xs text-xs font-semibold border-slate-300"
                                    >
                                        Kirim Revisi
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                @if($reviews->hasPages())
                    <div class="px-4 py-3 border-t border-slate-100">
                        {{ $reviews->links() }}
                    </div>
                @endif
            @endif
        </div>
    @endif
</div>
