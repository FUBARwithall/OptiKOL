<x-app-layout>
@if(auth()->user()?->role === 'kol')
    @php
        $kolProfile = auth()->user()->resolveKolProfile();
        $deals = $kolProfile
            ? \App\Models\CampaignKol::with(['campaign', 'submissions.reviews', 'contents'])
                ->where('kol_id', $kolProfile->id)
                ->latest()
                ->get()
            : collect();

        $allSubmissions = $deals->flatMap->submissions;
        $pendingOrRevisionCount = $allSubmissions->whereIn('status', ['pending_review', 'revision_requested'])->count();
        $approvedOrPublishedCount = $allSubmissions->whereIn('status', ['approved', 'published'])->count();
        $unresolvedRevisionsCount = $allSubmissions->flatMap->reviews->where('is_resolved', false)->count();

        $actionItems = collect();
        if ($kolProfile) {
            foreach ($deals as $deal) {
                $campName = $deal->campaign?->name ?? 'Kampanye';
                $dealUnresolved = $deal->submissions->flatMap->reviews->where('is_resolved', false)->count();
                if ($dealUnresolved > 0) {
                    $actionItems->push([
                        'glyph' => '!',
                        'tone' => 'text-amber-600',
                        'title' => "{$campName}: {$dealUnresolved} catatan revisi belum diselesaikan",
                        'desc' => 'Cek timestamp feedback dari PIC dan unggah versi video terbaru.',
                        'cta' => 'Lihat Revisi',
                        'url' => route('portal.revisions'),
                    ]);
                }

                $approvedDraft = $deal->submissions->firstWhere('status', 'approved');
                $hasPublished = $deal->submissions->contains('status', 'published') || $deal->contents->isNotEmpty();
                if ($approvedDraft && ! $hasPublished) {
                    $actionItems->push([
                        'glyph' => '✓',
                        'tone' => 'text-emerald-600',
                        'title' => "{$campName}: Draft v{$approvedDraft->version} disetujui — laporkan link live",
                        'desc' => 'Konten siap ditayangkan. Kirim URL postingan agar masuk jadwal tracking H+7.',
                        'cta' => 'Lapor Link Tayang',
                        'url' => route('portal.submissions', ['publishSubmissionId' => $approvedDraft->id]),
                    ]);
                }

                if ($deal->deal_status === 'awaiting_draft' && $deal->submissions->isEmpty()) {
                    $actionItems->push([
                        'glyph' => '·',
                        'tone' => 'text-slate-700',
                        'title' => "{$campName}: Menunggu draf video pertama Anda",
                        'desc' => 'Pastikan video draft sesuai brief SoW dan produk kampanye.',
                        'cta' => 'Upload Draft',
                        'url' => route('portal.submissions', ['campaignKolId' => $deal->id]),
                    ]);
                }
            }

            if (blank($kolProfile->phone) || blank($kolProfile->address)) {
                $actionItems->push([
                    'glyph' => '!',
                    'tone' => 'text-amber-600',
                    'title' => 'Lengkapi nomor WhatsApp & alamat pengiriman produk',
                    'desc' => 'Dibutuhkan tim internal sebelum pengiriman sample produk kampanye.',
                    'cta' => 'Lengkapi Profil',
                    'url' => route('portal.profile'),
                ]);
            }
        }
    @endphp

    <div class="space-y-6">
        {{-- TOP BAR --}}
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-4 border-b border-slate-200/60">
            <div>
                <p class="text-xs font-mono uppercase tracking-widest text-slate-400">Creator Portal</p>
                <h1 class="text-2xl font-black tracking-tight text-slate-900 mt-1">
                    Halo, {{ $kolProfile?->name ?? auth()->user()->name }}
                </h1>
                <p class="text-sm sm:text-sm text-slate-500 mt-0.5">
                    Pantau brief kampanye, unggah draf video, dan cek catatan revisi dari tim PIC.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('portal.profile') }}"
                    class="btn btn-sm btn-ghost border border-slate-300 text-slate-700 text-sm font-semibold active:scale-[0.98] transition-transform duration-100 ease-out"
                >
                    My Profile
                </a>
                <a
                    href="{{ route('portal.deliverables') }}"
                    class="btn btn-sm btn-ghost border border-slate-300 text-slate-700 text-sm font-semibold active:scale-[0.98] transition-transform duration-100 ease-out"
                >
                    Lihat Deliverables
                </a>
                <a
                    href="{{ route('portal.submissions') }}"
                    class="btn btn-sm btn-primary text-sm font-semibold gap-1.5 active:scale-[0.98] transition-transform duration-100 ease-out"
                >
                    <x-icon name="o-arrow-up-tray" class="w-4 h-4" />
                    Submit Video Draft
                </a>
            </div>
        </div>

        @if(! $kolProfile)
            <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50/60 p-10 text-center space-y-2">
                <x-icon name="o-user-circle" class="mx-auto h-9 w-9 text-slate-400" />
                <h3 class="text-sm font-bold text-slate-800">Profil Kreator Belum Ditautkan</h3>
                <p class="text-sm text-slate-500 max-w-md mx-auto">
                    Akun Anda (<span class="font-mono text-slate-700">{{ auth()->user()->email }}</span>) belum terhubung dengan data KOL di sistem. Silakan hubungi KOL Specialist untuk menautkan profil Anda.
                </p>
            </div>
        @else
            {{-- KPI METRICS --}}
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <x-stat-card label="Kampanye Aktif" :value="number_format($deals->count())" sub="Total penugasan kampanye" />
                <x-stat-card label="Draf Diproses" :value="number_format($pendingOrRevisionCount)" sub="Menunggu review / revisi" />
                <x-stat-card label="Catatan Revisi" :value="number_format($unresolvedRevisionsCount)" sub="Feedback belum diselesaikan" />
                <x-stat-card label="Disetujui / Tayang" :value="number_format($approvedOrPublishedCount)" sub="Konten lolos review" />
            </div>

            {{-- ACTION ITEMS / PERLU TINDAKAN --}}
            <div class="rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-2xs">
                <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/75 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Action Items · Perlu Tindakan</h2>
                        <p class="text-xs text-slate-500">Daftar tugas prioritas yang perlu segera ditindaklanjuti.</p>
                    </div>
                    <span class="font-mono text-xs font-semibold text-slate-500">{{ $actionItems->count() }} item</span>
                </div>

                @if($actionItems->isEmpty())
                    <div class="px-5 py-5 text-sm text-emerald-700 font-medium">
                        ✓ Semua tugas dan revisi Anda sudah selesai saat ini.
                    </div>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach($actionItems as $item)
                            <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/60 transition-colors">
                                <div class="flex items-start gap-2.5">
                                    <span class="font-mono text-sm font-bold {{ $item['tone'] }} mt-0.5">{{ $item['glyph'] }}</span>
                                    <div>
                                        <div class="text-sm font-bold text-slate-900">{{ $item['title'] }}</div>
                                        <div class="text-xs text-slate-500 mt-0.5">{{ $item['desc'] }}</div>
                                    </div>
                                </div>
                                <a
                                    href="{{ $item['url'] }}"
                                    class="btn btn-outline btn-xs text-sm font-semibold border-slate-300 shrink-0 self-start sm:self-auto"
                                >
                                    {{ $item['cta'] }}
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- ACTIVE DELIVERABLES PREVIEW --}}
            <div class="rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-2xs">
                <div class="px-5 py-3.5 border-b border-slate-100 bg-slate-50/75 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Penugasan Kampanye Terbaru</h2>
                        <p class="text-xs text-slate-500">Daftar kampanye yang sedang berjalan untuk Anda.</p>
                    </div>
                    <a href="{{ route('portal.deliverables') }}" class="text-sm font-semibold text-primary hover:underline">
                        Semua Deliverables &rarr;
                    </a>
                </div>

                @if($deals->isEmpty())
                    <div class="p-8 text-center text-sm text-slate-400">
                        Belum ada kampanye yang ditugaskan kepada Anda saat ini.
                    </div>
                @else
                    <div class="divide-y divide-slate-100">
                        @foreach($deals->take(5) as $deal)
                            <div class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50/60 transition-colors">
                                <div>
                                    <div class="font-bold text-sm text-slate-900">{{ $deal->campaign?->name ?? 'Kampanye' }}</div>
                                    <div class="text-xs text-slate-500 mt-0.5 flex flex-wrap items-center gap-2 font-mono">
                                        <span>Stage: {{ strtoupper(str_replace('_', ' ', $deal->deal_status ?: 'contacted')) }}</span>
                                        <span>&middot;</span>
                                        <span>Rate: Rp {{ number_format((float) ($deal->agreed_rate ?? $kolProfile->rate_card ?? 0), 0, ',', '.') }}</span>
                                        <span>&middot;</span>
                                        <span>{{ $deal->submissions->count() }} Submission</span>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <a href="{{ route('portal.revisions') }}" class="btn btn-ghost btn-xs text-sm text-slate-600">
                                        Catatan Revisi
                                    </a>
                                    <a href="{{ route('portal.submissions', ['campaignKolId' => $deal->id]) }}" class="btn btn-outline btn-xs text-sm font-semibold border-slate-300">
                                        Upload Draft
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>
@else
    <div class="space-y-8">
        
        {{-- TOP BAR: Title & Primary Action --}}
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-4 border-b border-slate-200">
            <div>
                <p class="text-sm font-mono uppercase tracking-widest text-slate-400">Influencer Ops</p>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">
                    Ringkasan Operasional
                </h1>
            </div>

            <div class="flex items-center gap-2">
                <a
                    href="{{ route('kols.calculator') }}"
                    class="btn btn-sm btn-ghost border border-slate-300 text-slate-700 text-sm font-medium"
                >
                    Kalkulator CPM
                </a>
                <a
                    href="{{ route('kols.index') }}"
                    class="btn btn-sm btn-primary text-sm font-medium"
                >
                    Buka Database KOL
                </a>
            </div>
        </div>

        @if(auth()->user()?->role === 'admin')
            <livewire:kols.approvals :compact="true" />
        @endif

        {{-- ROW 1: KEY NUMBERS (Stripe/Linear Clean Metric Strip) --}}
        <div class="grid grid-cols-2 md:grid-cols-4 border border-slate-200 bg-white rounded-xl divide-y sm:divide-y-0 sm:divide-x divide-slate-200">
            <a href="{{ route('kols.index') }}" class="p-5 hover:bg-slate-50 transition-colors text-center flex flex-col items-center justify-center">
                <p class="text-sm text-slate-500 font-medium">Database KOL</p>
                <p class="text-2xl font-semibold font-mono tracking-tight text-slate-900 mt-2">
                    {{ \App\Models\Kol::count() }}
                </p>
                <p class="text-xs text-slate-400 mt-1">Kreator terdaftar</p>
            </a>

            <a href="{{ route('campaigns.index') }}" class="p-5 hover:bg-slate-50 transition-colors text-center flex flex-col items-center justify-center">
                <p class="text-sm text-slate-500 font-medium">Kampanye Aktif</p>
                <p class="text-2xl font-semibold font-mono tracking-tight text-slate-900 mt-2">
                    {{ \App\Models\Campaign::where('status', 'active')->count() }}
                </p>
                <p class="text-xs text-slate-400 mt-1">Inisiatif berjalan</p>
            </a>

            <a href="{{ route('videos.reviews') }}" class="p-5 hover:bg-slate-50 transition-colors text-center flex flex-col items-center justify-center">
                <p class="text-sm text-slate-500 font-medium">Draf Perlu Review</p>
                <p class="text-2xl font-semibold font-mono tracking-tight {{ \App\Models\VideoSubmission::where('status', 'pending_review')->count() > 0 ? 'text-amber-600' : 'text-slate-900' }} mt-2">
                    {{ \App\Models\VideoSubmission::where('status', 'pending_review')->count() }}
                </p>
                <p class="text-xs text-slate-400 mt-1">Menunggu PIC</p>
            </a>

            <a href="{{ route('analytics.llm-audit') }}" class="p-5 hover:bg-slate-50 transition-colors text-center flex flex-col items-center justify-center">
                <p class="text-sm text-slate-500 font-medium">Audit AI H+7</p>
                <p class="text-2xl font-semibold font-mono tracking-tight text-slate-900 mt-2">
                    {{ \App\Models\LlmEvaluation::count() }}
                </p>
                <p class="text-xs text-slate-400 mt-1">Evaluasi sentimen & rehire</p>
            </a>
        </div>

        {{-- TRACKING CALENDAR (Admin & KOL Specialist) --}}
        <livewire:dashboard.tracking-calendar />

        {{-- ROW 2: BENCHMARK CPM (Clean Data Strip, No Playful Cards) --}}
        <div class="border border-slate-200 bg-white rounded-xl p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 pb-3 border-b border-slate-100">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Benchmark Evaluasi Biaya (Formula CPM Standar)</h2>
                    <p class="text-sm text-slate-500">Standar batas biaya per 1.000 tayangan: <span class="font-mono text-slate-700 font-medium">CPM = (Rate Card / V_avg) × 1.000</span></p>
                </div>
                <span class="text-sm font-mono text-slate-400">10 sampel konten terakhir</span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-5 gap-px bg-slate-200 rounded-lg overflow-hidden border border-slate-200">
                <div class="bg-white p-3.5 flex flex-col justify-between items-center text-center">
                    <span class="text-sm font-semibold text-emerald-700">Worth It</span>
                    <p class="text-sm font-mono font-bold text-slate-900 mt-2">&lt; Rp10.000</p>
                    <p class="text-xs text-slate-400 mt-1">Prioritas kolaborasi</p>
                </div>

                <div class="bg-white p-3.5 flex flex-col justify-between items-center text-center">
                    <span class="text-sm font-semibold text-teal-700">Bagus</span>
                    <p class="text-sm font-mono font-bold text-slate-900 mt-2">Rp10k – Rp16k</p>
                    <p class="text-xs text-slate-400 mt-1">Efisiensi tinggi</p>
                </div>

                <div class="bg-white p-3.5 flex flex-col justify-between items-center text-center">
                    <span class="text-sm font-semibold text-blue-700">OK</span>
                    <p class="text-sm font-mono font-bold text-slate-900 mt-2">Rp16k – Rp30k</p>
                    <p class="text-xs text-slate-400 mt-1">Rata-rata pasar</p>
                </div>

                <div class="bg-white p-3.5 flex flex-col justify-between items-center text-center">
                    <span class="text-sm font-semibold text-amber-700">Perlu Perbaikan</span>
                    <p class="text-sm font-mono font-bold text-slate-900 mt-2">Rp30k – Rp45k</p>
                    <p class="text-xs text-slate-400 mt-1">Perlu negosiasi</p>
                </div>

                <div class="bg-white p-3.5 flex flex-col justify-between items-center text-center">
                    <span class="text-sm font-semibold text-rose-700">Gagal</span>
                    <p class="text-sm font-mono font-bold text-slate-900 mt-2">&ge; Rp45.000</p>
                    <p class="text-xs text-slate-400 mt-1">Overpriced / Tolak</p>
                </div>
            </div>
        </div>

        {{-- ROW 3: TWO WORKING TABLES (Direct Operative Surface) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            
            {{-- Antrean Draf Video (7 Cols) --}}
            <div class="lg:col-span-7 border border-slate-200 bg-white rounded-xl overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">Draf Video Menunggu Peninjauan</h3>
                        <p class="text-sm text-slate-500">Antrean kiriman kreator yang memerlukan feedback</p>
                    </div>
                    <a href="{{ route('videos.reviews') }}" class="text-sm text-slate-600 hover:text-slate-900 font-medium">
                        Buka Semua &rarr;
                    </a>
                </div>

                @php
                    $pendingVideos = \App\Models\VideoSubmission::with(['campaignKol.kol', 'campaignKol.campaign'])
                        ->where('status', 'pending_review')
                        ->latest()
                        ->take(5)
                        ->get();
                @endphp

                @if($pendingVideos->count() > 0)
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-slate-100 bg-slate-50/50 text-slate-500 font-medium">
                                <th class="py-2.5 px-4 text-left">KOL / Kampanye</th>
                                <th class="py-2.5 px-3 text-center">Versi</th>
                                <th class="py-2.5 px-3 text-center">Dikirim</th>
                                <th class="py-2.5 px-4 text-right">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($pendingVideos as $pv)
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="py-3 px-4 text-left">
                                        <p class="font-medium text-slate-900">{{ $pv->campaignKol?->kol?->name ?? 'Kreator' }}</p>
                                        <p class="text-xs text-slate-400 mt-0.5">{{ $pv->campaignKol?->campaign?->name ?? '-' }}</p>
                                    </td>
                                    <td class="py-3 px-3 text-center font-mono text-slate-600">
                                        v{{ $pv->version }}
                                    </td>
                                    <td class="py-3 px-3 text-center text-slate-400 font-mono">
                                        {{ $pv->created_at ? $pv->created_at->diffForHumans(null, true) : '-' }}
                                    </td>
                                    <td class="py-3 px-4 text-right">
                                        <a href="{{ route('videos.reviews') }}" class="text-slate-900 hover:underline font-medium">
                                            Tinjau
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <div class="p-8 text-center text-sm text-slate-400">
                        Tidak ada draf video yang menunggu peninjauan saat ini.
                    </div>
                @endif
            </div>

            {{-- Komposisi Tier KOL (5 Cols) --}}
            <div class="lg:col-span-5 border border-slate-200 bg-white rounded-xl p-5 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">Komposisi Tier KOL</h3>
                        <p class="text-sm text-slate-500">Sebaran kreator terdaftar</p>
                    </div>
                    <a href="{{ route('kols.index') }}" class="text-sm text-slate-600 hover:text-slate-900 font-medium">
                        Direktori &rarr;
                    </a>
                </div>

                @php
                    $tierCounts = \App\Models\Kol::selectRaw('tier, count(*) as total')
                        ->whereNotNull('tier')
                        ->groupBy('tier')
                        ->pluck('total', 'tier');
                    $totalKolWithTier = max(1, \App\Models\Kol::whereNotNull('tier')->count());
                    
                    $tierList = [
                        'nano' => 'Nano (< 10k)',
                        'micro_b' => 'Micro B (10k - 50k)',
                        'micro_a' => 'Micro A (50k - 100k)',
                        'middle_b' => 'Middle B (100k - 250k)',
                        'middle_a' => 'Middle A (250k - 500k)',
                        'macro_b' => 'Macro B (500k - 750k)',
                        'mega' => 'Mega & Super (> 1M)',
                    ];
                @endphp

                <div class="space-y-2.5">
                    @foreach($tierList as $key => $label)
                        @php
                            $val = $tierCounts[$key] ?? ($key === 'mega' ? (($tierCounts['mega'] ?? 0) + ($tierCounts['super_mega'] ?? 0)) : 0);
                            $pct = round(($val / $totalKolWithTier) * 100);
                        @endphp
                        <div>
                            <div class="flex justify-between text-sm py-0.5">
                                <span class="text-slate-600 font-medium">{{ $label }}</span>
                                <span class="font-mono text-slate-900">{{ $val }} <span class="text-slate-400 font-normal">({{ $pct }}%)</span></span>
                            </div>
                            <div class="h-1.5 w-full bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full bg-slate-800 rounded-full" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

        </div>

    </div>
@endif
</x-app-layout>
