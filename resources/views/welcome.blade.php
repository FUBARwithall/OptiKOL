<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>OptiKOL — Torch KOL Decision & Campaign Platform</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Styles -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-[#f8fafc] font-sans text-slate-900 antialiased flex flex-col">
        {{-- Top Navigation --}}
        <header class="border-b border-slate-200/80 bg-white/90 backdrop-blur-sm sticky top-0 z-20">
            <div class="max-w-6xl mx-auto px-6 h-16 flex items-center justify-between gap-4">
                <a href="/" class="flex items-center gap-2.5">
                    <span class="tracking-tight text-slate-900 font-extrabold text-xl">
                        Opti<span class="text-primary font-black">KOL</span>
                    </span>
                    <span class="hidden sm:inline-block text-[10px] font-mono uppercase tracking-widest text-slate-400 border-l border-slate-200 pl-2.5">
                        Torch Platform
                    </span>
                </a>

                <nav class="flex items-center gap-2.5">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-primary btn-sm text-xs font-semibold">
                            Buka Dashboard
                        </a>
                    @else
                        @if (Route::has('login'))
                            <a href="{{ route('login') }}" class="btn btn-ghost btn-sm text-xs font-semibold text-slate-700 hover:text-slate-900">
                                Masuk
                            </a>
                        @endif
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="btn btn-primary btn-sm text-xs font-semibold">
                                Daftar
                            </a>
                        @endif
                    @endauth
                </nav>
            </div>
        </header>

        {{-- Main Content --}}
        <main class="flex-1 flex items-center">
            <div class="max-w-6xl mx-auto px-6 py-16 sm:py-24 w-full space-y-16">
                {{-- Hero --}}
                <section class="max-w-3xl space-y-6">
                    <div class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1 text-[11px] font-mono uppercase tracking-wider text-slate-500">
                        <span class="h-1.5 w-1.5 rounded-full bg-primary"></span>
                        PT Torch Global Indonesia &middot; KOL Decision &amp; Workflow
                    </div>

                    <h1 class="text-3xl sm:text-5xl font-black tracking-tight text-slate-900 leading-[1.12]">
                        Seleksi kreator terbaik, kelola task VT, hingga audit H+7 dalam satu alur.
                    </h1>

                    <p class="text-base sm:text-lg text-slate-600 leading-relaxed max-w-2xl">
                        OptiKOL membantu tim Influencer Relations dan kreator Torch menyusun rekomendasi KOL berbasis MOORA, memantau produksi multi-task konten, dan mengevaluasi performa pasca-tayang secara terukur.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        @auth
                            <a href="{{ route('dashboard') }}" class="btn btn-primary px-6 text-sm font-semibold">
                                Lanjut ke Dashboard &rarr;
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-primary px-6 text-sm font-semibold">
                                Masuk ke Platform &rarr;
                            </a>
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}" class="btn btn-outline border-slate-300 bg-white px-6 text-sm font-semibold text-slate-700 hover:border-slate-400 hover:bg-slate-50">
                                    Buat Akun Baru
                                </a>
                            @endif
                        @endauth
                    </div>
                </section>

                {{-- 3 Core Capabilities --}}
                <section class="grid grid-cols-1 md:grid-cols-3 gap-4 border-t border-slate-200/80 pt-10">
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-6 space-y-2">
                        <div class="text-[11px] font-mono uppercase tracking-wider text-primary font-semibold">01 · DSS / MOORA</div>
                        <h2 class="text-base font-bold text-slate-900">Rekomendasi KOL Terukur</h2>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Hitung kecocokan persona, CPM, engagement rate, dan rehire score untuk menyusun bundle kreator sesuai plafon anggaran.
                        </p>
                    </div>

                    <div class="rounded-2xl border border-slate-200/80 bg-white p-6 space-y-2">
                        <div class="text-[11px] font-mono uppercase tracking-wider text-primary font-semibold">02 · Multi-Task VT</div>
                        <h2 class="text-base font-bold text-slate-900">Deal Pipeline &amp; Creator Portal</h2>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Atur deliverables per task VT, kirim SoW via WhatsApp, review video ber-timestamp, dan pantau progres langsung dari portal kreator.
                        </p>
                    </div>

                    <div class="rounded-2xl border border-slate-200/80 bg-white p-6 space-y-2">
                        <div class="text-[11px] font-mono uppercase tracking-wider text-primary font-semibold">03 · H+7 &amp; AI Audit</div>
                        <h2 class="text-base font-bold text-slate-900">Tracking &amp; Kepatuhan Brief</h2>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Tarik metrik aktual H+7 secara otomatis via Apify lalu audit transkrip, sentimen komentar, dan kepatuhan SoW dengan Gemini AI.
                        </p>
                    </div>
                </section>
            </div>
        </main>

        {{-- Footer --}}
        <footer class="border-t border-slate-200/80 bg-white">
            <div class="max-w-6xl mx-auto px-6 py-5 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-400 font-mono">
                <span>OptiKOL &middot; Torch KOL Decision Platform</span>
                <div class="flex items-center gap-4">
                    <a href="{{ route('login') }}" class="hover:text-slate-700">Masuk</a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="hover:text-slate-700">Daftar</a>
                    @endif
                </div>
            </div>
        </footer>
    </body>
</html>
