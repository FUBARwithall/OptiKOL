<div class="space-y-6 max-w-4xl mx-auto">
    {{-- HEADER --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-3 border-b border-slate-200">
        <div>
            <div class="flex items-center gap-2 text-[11px] font-mono tracking-wider text-slate-400 uppercase">
                <span>System Configuration / API Credentials</span>
                <span>&middot;</span>
                <span class="font-bold text-slate-600">AES-256 Encrypted</span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 mt-1">
                Pengaturan Sistem & Kredensial API
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Kelola API Token pihak ketiga (Apify Scraper, Gemini AI, dan WhatsApp WAHA). Kredensial disimpan langsung di database secara terenkripsi (AES-256).
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <button
                wire:click="saveSettings"
                class="btn btn-sm btn-primary text-xs font-semibold active:scale-[0.98] transition-transform duration-150 ease-out"
            >
                <x-icon name="o-check" class="w-4 h-4" />
                <span>Simpan Kredensial</span>
            </button>
        </div>
    </div>

    {{-- NOTICE BANNER --}}
    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 flex items-start gap-3">
        <div class="p-1 rounded-md bg-white border border-slate-200 text-slate-700 shrink-0">
            <x-icon name="o-shield-check" class="w-4 h-4" />
        </div>
        <div class="text-xs text-slate-600 leading-relaxed">
            <span class="font-bold text-slate-900">Penyimpanan Terenkripsi di Database Server</span>
            <p class="mt-0.5">
                Nilai token disimpan di tabel database dan dienkripsi secara simetris oleh Laravel. File <code class="bg-white px-1 py-0.5 border border-slate-200 rounded font-mono text-[11px]">.env</code> tidak lagi digunakan sebagai fallback.
            </p>
        </div>
    </div>

    {{-- FORM SECTION: APIFY SCRAPER --}}
    <div class="border border-slate-200 bg-white rounded-xl p-5 space-y-4">
        <div class="flex items-start justify-between gap-4 pb-3 border-b border-slate-100">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-semibold text-slate-900">Apify Scraper API Token</h2>
                    @if(\App\Models\AppSetting::has('apify_api_token'))
                        <span class="text-xs font-mono font-medium text-emerald-600">
                            ✓ Aktif di DB
                        </span>
                    @else
                        <span class="text-xs font-mono font-medium text-slate-400">
                            · Belum diatur
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 mt-0.5">
                    Digunakan oleh worker otomatis untuk mengambil data follower, views video, dan engagement TikTok, Instagram, serta YouTube.
                </p>
            </div>
            
            <button
                type="button"
                wire:click="testApifyConnection"
                class="btn btn-xs btn-outline btn-primary shrink-0 text-xs"
            >
                Uji Koneksi Token
            </button>
        </div>

        <div class="space-y-2">
            <label class="text-xs font-semibold text-slate-700">Token API</label>
            <div class="relative">
                <input
                    type="{{ $showApify ? 'text' : 'password' }}"
                    wire:model="apifyToken"
                    placeholder="apify_api_..."
                    class="input input-bordered input-sm w-full font-mono text-xs pr-20"
                />
                <button
                    type="button"
                    wire:click="$toggle('showApify')"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[11px] font-medium text-slate-400 hover:text-slate-700"
                >
                    {{ $showApify ? 'Sembunyikan' : 'Perlihatkan' }}
                </button>
            </div>
            @if($apifyStatus)
                <p class="text-[11px] font-mono font-medium {{ str_contains($apifyStatus, 'Terkoneksi') ? 'text-emerald-600' : 'text-rose-600' }}">
                    Status: {{ $apifyStatus }}
                </p>
            @endif
        </div>
    </div>

    {{-- FORM SECTION: GEMINI AI API --}}
    <div class="border border-slate-200 bg-white rounded-xl p-5 space-y-4">
        <div class="flex items-start justify-between gap-4 pb-3 border-b border-slate-100">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-semibold text-slate-900">Google Gemini API Key</h2>
                    @if(\App\Models\AppSetting::has('gemini_api_key'))
                        <span class="text-xs font-mono font-medium text-emerald-600">
                            ✓ Aktif di DB
                        </span>
                    @else
                        <span class="text-xs font-mono font-medium text-slate-400">
                            · Belum diatur
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 mt-0.5">
                    Digunakan untuk modul Audit Konten LLM (analisis sentimen komentar audiens, kepatuhan brief SOW, dan skor rekomendasi rehire).
                </p>
            </div>
        </div>

        <div class="space-y-2">
            <label class="text-xs font-semibold text-slate-700">API Key Gemini</label>
            <div class="relative">
                <input
                    type="{{ $showGemini ? 'text' : 'password' }}"
                    wire:model="geminiApiKey"
                    placeholder="AIzaSy..."
                    class="input input-bordered input-sm w-full font-mono text-xs pr-20"
                />
                <button
                    type="button"
                    wire:click="$toggle('showGemini')"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[11px] font-medium text-slate-400 hover:text-slate-700"
                >
                    {{ $showGemini ? 'Sembunyikan' : 'Perlihatkan' }}
                </button>
            </div>
        </div>
    </div>

    {{-- FORM SECTION: WAHA WHATSAPP GATEWAY --}}
    <div class="border border-slate-200 bg-white rounded-xl p-5 space-y-4">
        <div class="flex items-start justify-between gap-4 pb-3 border-b border-slate-100">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-semibold text-slate-900">WhatsApp HTTP API (WAHA) Gateway</h2>
                    @if(\App\Models\AppSetting::has('waha_api_url'))
                        <span class="text-xs font-mono font-medium text-emerald-600">
                            ✓ Aktif di DB
                        </span>
                    @else
                        <span class="text-xs font-mono font-medium text-slate-400">
                            · Belum diatur
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 mt-0.5">
                    Digunakan untuk penyiaran pesan WhatsApp penugasan brief, pengingat jadwal kirim draf video, dan broadcast SOW Torch.
                </p>
            </div>

            <button
                type="button"
                wire:click="testWahaConnection"
                class="btn btn-xs btn-outline btn-primary shrink-0 text-xs"
            >
                Uji Ping Server WAHA
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="space-y-2">
                <label class="text-xs font-semibold text-slate-700">Endpoint URL Server WAHA</label>
                <input
                    type="url"
                    wire:model="wahaApiUrl"
                    placeholder="http://localhost:3000"
                    class="input input-bordered input-sm w-full font-mono text-xs"
                />
            </div>

            <div class="space-y-2">
                <label class="text-xs font-semibold text-slate-700">Nama Sesi WhatsApp (Session)</label>
                <input
                    type="text"
                    wire:model="wahaSession"
                    placeholder="default"
                    class="input input-bordered input-sm w-full font-mono text-xs"
                />
            </div>
        </div>

        @if($wahaStatus)
            <p class="text-[11px] font-mono font-medium {{ str_contains($wahaStatus, 'Terkoneksi') ? 'text-emerald-600' : 'text-amber-600' }}">
                Status: {{ $wahaStatus }}
            </p>
        @endif
    </div>

    {{-- SUBMIT BOTTOM BAR --}}
    <div class="flex items-center justify-end gap-3 pt-2">
        <button
            type="button"
            wire:click="saveSettings"
            class="btn btn-sm btn-primary text-xs font-semibold active:scale-[0.98] transition-transform duration-150 ease-out"
        >
            Simpan Semua Perubahan
        </button>
    </div>
</div>
