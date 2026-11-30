<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'OptiKOL - Torch KOL Decision Platform') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen font-sans antialiased bg-[#f8fafc]">

        {{-- NAVBAR (Mobile only) --}}
        <x-nav sticky class="lg:hidden bg-white/95 backdrop-blur-sm border-b border-slate-200/80">
            <x-slot:brand>
                <div class="flex items-center gap-2 font-bold text-lg text-primary">
                    <span class="text-slate-900 tracking-tight font-extrabold">Opti<span class="text-primary font-black">KOL</span></span>
                </div>
            </x-slot:brand>
            <x-slot:actions>
                <label for="main-drawer" class="lg:hidden btn btn-sm btn-circle btn-ghost">
                    <x-icon name="o-bars-3" class="w-5 h-5 text-slate-600" />
                </label>
            </x-slot:actions>
        </x-nav>

        {{-- MAIN LAYOUT WITH SIDEBAR DRAWER --}}
        <x-main full-width>
            <x-slot:sidebar drawer="main-drawer" collapsible class="bg-white border-r border-slate-200/80 min-h-screen">

                {{-- BRAND --}}
                <div class="hidden-when-collapsed hidden lg:flex items-center gap-2.5 px-6 pt-6 pb-4 font-bold text-lg">
                    <span class="tracking-tight text-slate-900 font-extrabold text-xl">Opti<span class="text-primary font-black">KOL</span></span>
                </div>
                <div class="display-when-collapsed hidden pt-6 pb-4 text-center">
                    <span class="inline-block px-1.5 py-0.5 rounded bg-slate-900 text-white font-mono text-[11px] font-black tracking-widest shadow-xs" title="Torch OptiKOL">T</span>
                </div>

                {{-- USER PROFILE SUMMARY --}}
                @if($user = auth()->user())
                    <div class="hidden-when-collapsed px-3.5 py-3 mx-3 my-2 bg-slate-50 border border-slate-200/60 rounded-xl flex items-center gap-3">
                        <div class="avatar placeholder shrink-0">
                            <div class="bg-slate-100 text-slate-700 rounded-md w-8 h-8 flex items-center justify-center font-mono text-xs font-bold border border-slate-200/80">
                                <span>{{ strtoupper(substr($user->name, 0, 2)) }}</span>
                            </div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-bold text-slate-900 truncate">{{ $user->name }}</p>
                            <p class="text-[10px] font-mono uppercase tracking-wider text-slate-400 font-medium">{{ str_replace('_', ' ', $user->role) }}</p>
                        </div>
                    </div>
                    <div class="display-when-collapsed hidden my-3 text-center" title="{{ $user->name }} ({{ str_replace('_', ' ', $user->role) }})">
                        <div class="avatar placeholder inline-flex">
                            <div class="bg-slate-100 text-slate-700 rounded-md w-8 h-8 flex items-center justify-center font-mono text-xs font-bold border border-slate-200/80">
                                <span>{{ strtoupper(substr($user->name, 0, 2)) }}</span>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- NAVIGATION MENU --}}
                <x-menu activate-by-route>
                    <x-menu-item title="Dashboard" icon="o-home" link="{{ route('dashboard') }}" />
                    
                    @if(auth()->user()?->role !== 'kol')
                        <x-menu-sub title="KOL Management" icon="o-user-group">
                            <x-menu-item title="KOL Database" icon="o-table-cells" link="{{ route('kols.index') }}" />
                            <x-menu-item title="Persona" icon="o-user-circle" link="{{ route('personas.index') }}" />
                            <x-menu-item title="Produk Torch" icon="o-cube" link="{{ route('products.index') }}" />
                            @if(auth()->user()?->role === 'admin')
                                @php
                                    $pendingApprovalsNav = \App\Models\User::where('approval_status', 'pending')->count();
                                @endphp
                                <x-menu-item
                                    title="Persetujuan Akun{{ $pendingApprovalsNav > 0 ? ' (' . $pendingApprovalsNav . ')' : '' }}"
                                    icon="o-shield-check"
                                    link="{{ route('kols.approvals') }}"
                                />
                            @endif
                        </x-menu-sub>

                        <x-menu-sub title="Campaigns" icon="o-megaphone">
                            <x-menu-item title="All Campaigns" icon="o-queue-list" link="{{ route('campaigns.index') }}" />
                            <x-menu-item title="Deal Pipeline" icon="o-funnel" link="{{ route('campaigns.pipeline') }}" />
                            <x-menu-item title="SoW & WA Broadcast" icon="o-chat-bubble-left-right" link="{{ route('campaigns.broadcast') }}" />
                        </x-menu-sub>

                        <x-menu-sub title="Video & Tracking" icon="o-video-camera">
                            <x-menu-item title="Review Drafts" icon="o-pencil-square" link="{{ route('videos.reviews') }}" />
                            <x-menu-item title="H+7 Auto Tracker" icon="o-clock" link="{{ route('videos.tracker') }}" />
                            <x-menu-item title="LLM Content Audit" icon="o-sparkles" link="{{ route('analytics.llm-audit') }}" />
                        </x-menu-sub>

                        @if(auth()->user()?->role === 'admin')
                            <x-menu-item title="Pengaturan API" icon="o-cog-6-tooth" link="{{ route('settings.index') }}" />
                        @endif
                    @else
                        {{-- Dedicated KOL Portal Menu --}}
                        <x-menu-sub title="KOL Portal" icon="o-user-circle">
                            <x-menu-item title="My Deliverables" icon="o-clipboard-document-list" link="{{ route('portal.deliverables') }}" />
                            <x-menu-item title="Submit Video Draft" icon="o-arrow-up-tray" link="{{ route('portal.submissions') }}" />
                            <x-menu-item title="Revision Notes" icon="o-chat-bubble-bottom-center-text" link="{{ route('portal.revisions') }}" />
                            <x-menu-item title="My Profile" icon="o-user" link="{{ route('portal.profile') }}" />
                        </x-menu-sub>
                    @endif

                    <x-menu-separator />

                    {{-- Logout --}}
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-menu-item title="Log Out" icon="o-arrow-left-on-rectangle" link="{{ route('logout') }}" onclick="event.preventDefault(); this.closest('form').submit();" />
                    </form>
                </x-menu>
            </x-slot:sidebar>

            {{-- MAIN PAGE CONTENT --}}
            <x-slot:content>
                <div class="p-4 lg:p-8 max-w-[1600px] mx-auto w-full">
                    {{ $slot }}
                </div>
            </x-slot:content>
        </x-main>

        {{-- TOAST NOTIFICATIONS (Redesigned to match ScraperToast card UI) --}}
        <x-custom-toast />

        @if(auth()->user()?->role !== 'kol')
            {{-- PERSISTENT BACKGROUND SCRAPER TOAST --}}
            <livewire:components.scraper-toast />
        @endif

    </body>
</html>
