<x-app-layout>
    <div class="max-w-3xl space-y-6">
        {{-- HEADER --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-3 border-b border-slate-200/60">
            <div>
                <div class="flex items-center gap-2 text-xs font-mono tracking-wider text-slate-400 uppercase">
                    <span>Account / Profil Akun</span>
                    @if(auth()->user()?->role)
                        <span>&middot;</span>
                        <span class="font-bold text-slate-600">{{ strtoupper(str_replace('_', ' ', auth()->user()->role)) }}</span>
                    @endif
                </div>
                <h1 class="text-2xl font-black tracking-tight text-slate-900 mt-1">
                    Profil Akun
                </h1>
                <p class="text-sm sm:text-sm text-slate-500 mt-0.5">
                    Kelola foto profil, informasi akun, kata sandi, dan pengaturan keamanan Anda.
                </p>
            </div>
        </div>

        {{-- SINGLE COLUMN STACK --}}
        <div class="space-y-6">
            <div class="rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-2xs">
                <livewire:profile.update-profile-information-form />
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-2xs">
                <livewire:profile.update-password-form />
            </div>

            <div class="rounded-2xl border border-rose-200/80 bg-white overflow-hidden shadow-2xs">
                <livewire:profile.delete-user-form />
            </div>
        </div>
    </div>
</x-app-layout>
