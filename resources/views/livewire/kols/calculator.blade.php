<div class="space-y-6">

    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">
                Kalkulator CPM & Kelayakan Torch
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Formula internal Torch: Menghitung Cost Per Mille (CPM) dari sampel 10 video untuk menyaring kreator dengan harga sepadan.
            </p>
        </div>

        <div class="flex items-center gap-2 self-start sm:self-auto">
            <a href="{{ route('kols.index') }}" class="btn btn-outline btn-sm gap-2 text-xs">
                <x-icon name="o-table-cells" class="w-4 h-4" />
                <span>Lihat Database KOL</span>
            </a>
        </div>
    </div>

    @if (session()->has('success'))
        <div class="alert bg-emerald-600 text-white shadow-sm rounded-xl py-3 px-4 flex items-center gap-2.5">
            <x-icon name="o-check-circle" class="w-5 h-5 shrink-0" />
            <span class="text-xs sm:text-sm font-semibold">{{ session('success') }}</span>
        </div>
    @endif

    {{-- TOP: LIVE RESULT BADGE & METRICS --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        
        {{-- STATUS CARD --}}
        <div class="card-refined p-5 md:col-span-2 flex flex-col justify-between">
            <div>
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Hasil Evaluasi Kelayakan Torch</span>
                <div class="mt-2.5 flex flex-wrap items-center gap-3">
                    @if($this->cpmStatus === 'worth_it')
                        <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-extrabold bg-emerald-600 text-white shadow-xs">Worth It!</span>
                        <span class="text-xs sm:text-sm font-bold text-emerald-800">Prioritas Rekrutmen Utama (&lt; Rp10.000)</span>
                    @elseif($this->cpmStatus === 'bagus')
                        <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-extrabold bg-teal-600 text-white shadow-xs">Bagus</span>
                        <span class="text-xs sm:text-sm font-bold text-teal-800">Sangat Direkomendasikan (Rp10k - Rp16k)</span>
                    @elseif($this->cpmStatus === 'ok')
                        <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-extrabold bg-blue-600 text-white shadow-xs">OK</span>
                        <span class="text-xs sm:text-sm font-bold text-blue-800">Sesuai Standar Pasar (Rp16k - Rp30k)</span>
                    @elseif($this->cpmStatus === 'perlu_diperbaiki')
                        <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-extrabold bg-amber-500 text-amber-950 shadow-xs">Perlu Perbaikan</span>
                        <span class="text-xs sm:text-sm font-bold text-amber-800">Butuh Negosiasi Rate (Rp30k - Rp45k)</span>
                    @elseif($this->cpmStatus === 'gagal')
                        <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-extrabold bg-rose-600 text-white shadow-xs">Gagal</span>
                        <span class="text-xs sm:text-sm font-bold text-rose-800">Ditolak / Overpriced (&ge; Rp45.000)</span>
                    @else
                        <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-bold bg-slate-100 text-slate-500">Belum Cukup Data</span>
                        <span class="text-xs text-slate-400">Masukkan rate card dan views</span>
                    @endif
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-100 text-[11px] text-slate-500 flex items-center gap-1.5">
                <x-icon name="o-information-circle" class="w-4 h-4 text-primary shrink-0" />
                <span>Dihitung reaktif instan saat Anda mengetik sampel views di bawah.</span>
            </div>
        </div>

        {{-- CPM STAT --}}
        <div class="card-refined p-5 flex flex-col justify-between">
            <div>
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Cost Per Mille (CPM)</span>
                <p class="text-2xl sm:text-3xl font-extrabold font-mono text-slate-900 mt-1 tracking-tight">
                    Rp{{ number_format($this->cpm, 0, ',', '.') }}
                </p>
            </div>
            <p class="text-xs text-slate-400 mt-2">Biaya per 1.000 tayangan</p>
        </div>

        {{-- VIEWS STAT --}}
        <div class="card-refined p-5 flex flex-col justify-between">
            <div>
                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Metrik Tayangan</span>
                <div class="mt-1 flex items-baseline gap-2">
                    <p class="text-xl font-bold font-mono text-slate-900">
                        {{ number_format($this->avgViews) }}
                    </p>
                    <span class="text-xs text-slate-400 font-mono">avg</span>
                </div>
                <div class="flex items-baseline gap-2">
                    <p class="text-sm font-semibold font-mono text-slate-600">
                        {{ number_format($this->medianViews) }}
                    </p>
                    <span class="text-[11px] text-slate-400 font-mono">median</span>
                </div>
            </div>
            <p class="text-xs text-slate-400 mt-2">10 sampel video</p>
        </div>

    </div>

    {{-- INPUT SECTION --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- 10 VIDEO VIEWS INPUT (2 COLS) --}}
        <div class="card-refined p-6 lg:col-span-2">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <div class="p-1 rounded-lg bg-primary/10 text-primary">
                        <x-icon name="o-video-camera" class="w-4 h-4" />
                    </div>
                    <h2 class="text-base font-bold text-slate-900 tracking-tight">
                        Sampel Tayangan 10 Video Terakhir
                    </h2>
                </div>
                <span class="text-[11px] font-mono font-medium text-slate-400 bg-slate-50 px-2 py-0.5 rounded border border-slate-200/60">Sample N=10</span>
            </div>

            {{-- RATE CARD INPUT --}}
            <div class="mb-5 p-4 rounded-xl bg-slate-50/80 border border-slate-200/60">
                <x-input
                    label="Rate Card Ditawarkan KOL (IDR)"
                    type="number"
                    wire:model.live.debounce.300ms="rateCard"
                    placeholder="mis. 1500000"
                    class="font-mono text-lg font-bold"
                    prefix="Rp" />
            </div>

            {{-- 10 VIDEO INPUTS IN 2-ROW GRID --}}
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                @for($i = 0; $i < 10; $i++)
                    <div>
                        <label class="label py-1"><span class="label-text text-[11px] font-bold text-slate-600">Video #{{ $i + 1 }}</span></label>
                        <input
                            type="number"
                            wire:model.live.debounce.300ms="views.{{ $i }}"
                            class="input input-bordered input-sm w-full font-mono text-xs focus:border-primary focus:ring-1 focus:ring-primary/20"
                            placeholder="Views..." />
                    </div>
                @endfor
            </div>

            <div class="mt-5 p-3 rounded-xl bg-slate-50 border border-slate-200/60 text-xs text-slate-600 flex items-center justify-between">
                <span>💡 <strong>Median Views:</strong> Digunakan untuk menangkal bias 1 video viral palsu agar kalkulasi CPM mencerminkan performa riil.</span>
            </div>
        </div>

        {{-- QUICK SAVE TO DATABASE FORM --}}
        <div class="card-refined p-6">
            <div class="flex items-center gap-2 mb-2 pb-3 border-b border-slate-100">
                <div class="p-1 rounded-lg bg-primary/10 text-primary">
                    <x-icon name="o-bookmark" class="w-4 h-4" />
                </div>
                <h2 class="text-base font-bold text-slate-900 tracking-tight">
                    Simpan ke Database
                </h2>
            </div>
            <p class="text-xs text-slate-500 mb-4">
                Daftarkan kreator ini ke katalog database Torch langsung dengan hasil kalkulasi di samping.
            </p>

            <form wire:submit.prevent="saveToDatabase" class="space-y-3.5">
                <x-input label="Nama KOL" wire:model="kolName" placeholder="mis. Budi Explorer" required />
                
                <div>
                    <label class="label py-1"><span class="label-text text-xs font-semibold text-slate-600">Platform</span></label>
                    <select wire:model="platform" class="select select-bordered select-sm w-full text-xs">
                        <option value="tiktok">TikTok</option>
                        <option value="instagram">Instagram</option>
                        <option value="youtube">YouTube</option>
                    </select>
                </div>

                <x-input label="URL Profil" wire:model="profileUrl" placeholder="https://tiktok.com/@budi" required />
                <x-input label="Total Followers" type="number" wire:model="followers" placeholder="50000" required />

                <div class="pt-2">
                    <x-button label="Simpan Profil KOL" icon="o-check" type="submit" class="btn-primary btn-sm w-full font-semibold shadow-xs" spinner="saveToDatabase" />
                </div>
            </form>
        </div>

    </div>

</div>
