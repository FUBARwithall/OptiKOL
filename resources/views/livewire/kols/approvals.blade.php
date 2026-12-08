<div class="{{ $compact ? 'space-y-3' : 'space-y-6' }}">
    @if(! $compact)
        <div class="pb-2 border-b border-slate-200/60">
            <div class="text-xs font-mono tracking-wider text-slate-400 uppercase">
                KOL Management / Persetujuan Akun
            </div>
            <h1 class="text-2xl font-black tracking-tight text-slate-900 mt-1">
                Persetujuan Akun Baru
            </h1>
            <p class="text-sm sm:text-sm text-slate-500 mt-0.5">
                Setujui akun pendaftar baru dan tetapkan role sebagai KOL Specialist atau KOL.
            </p>
        </div>
    @endif

    <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
        @if($compact)
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-2">
                <h2 class="text-sm font-semibold text-slate-900">
                    Persetujuan Akun Baru
                    @if($pendingCount > 0)
                        <span class="ml-1.5 px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-800 font-mono text-xs font-bold">{{ $pendingCount }}</span>
                    @endif
                </h2>
            </div>
        @endif
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/75 text-xs font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-4">Pendaftar</th>
                        <th class="py-3 px-3 text-center">Tanggal Daftar</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($users as $u)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="py-3 px-4">
                                <div class="font-bold text-slate-900">{{ $u->name }}</div>
                                <div class="text-xs font-mono text-slate-500">{{ $u->email }}</div>
                            </td>
                            <td class="py-3 px-3 text-center font-mono text-xs text-slate-500">
                                {{ $u->created_at?->format('d M Y H:i') }}
                            </td>
                            <td class="py-3 px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        wire:click="openApproveModal('{{ $u->id }}')"
                                        class="btn btn-primary btn-xs text-xs font-semibold"
                                    >
                                        Setujui
                                    </button>
                                    @if($u->id !== auth()->id())
                                        <button
                                            type="button"
                                            wire:click="openRejectModal('{{ $u->id }}')"
                                            class="btn btn-ghost btn-xs text-xs font-semibold text-rose-600 hover:bg-rose-50"
                                        >
                                            Tolak
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="py-8 text-center text-sm text-slate-400">
                                Tidak ada akun yang menunggu persetujuan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">
                {{ $users->links() }}
            </div>
        @endif
    </div>

    {{-- APPROVE MODAL --}}
    <x-modal wire:model="showApproveModal" title="Setujui & Tetapkan Role Akun" class="backdrop-blur-sm">
        <form wire:submit.prevent="confirmApprove" class="space-y-4">
            <div class="rounded-lg bg-slate-50 border border-slate-200/80 p-3 text-sm space-y-0.5">
                <div class="font-bold text-slate-900">{{ $approvingUserName }}</div>
                <div class="font-mono text-slate-500">{{ $approvingUserEmail }}</div>
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Tetapkan Role *</label>
                <select wire:model.live="approveRole" class="select select-bordered select-sm w-full text-sm font-semibold leading-normal">
                    <option value="kol_specialist">KOL Specialist (Tim Internal)</option>
                    <option value="kol">KOL / Creator Portal</option>
                    <option value="admin">Admin</option>
                </select>
                @error('approveRole') <p class="mt-1 text-xs text-error">{{ $message }}</p> @enderror
            </div>

            @if($approveRole === 'kol')
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Tautkan ke Profil KOL (Opsional)</label>
                    <select wire:model="approveKolId" class="select select-bordered select-sm w-full text-sm leading-normal">
                        <option value="">-- Belum ditautkan --</option>
                        @foreach($availableKols as $k)
                            <option value="{{ $k->id }}">{{ $k->name }}{{ $k->email ? " ({$k->email})" : '' }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="modal-action mt-5">
                <button type="button" wire:click="$set('showApproveModal', false)" class="btn btn-ghost btn-sm text-sm">Batal</button>
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="confirmApprove"
                    class="btn btn-primary btn-sm text-sm font-semibold gap-1.5"
                >
                    <span wire:loading wire:target="confirmApprove" class="loading loading-spinner loading-xs"></span>
                    Setujui Akun
                </button>
            </div>
        </form>
    </x-modal>

    {{-- REJECT MODAL --}}
    <x-modal wire:model="showRejectModal" title="Tolak Pendaftaran Akun" class="backdrop-blur-sm">
        <form wire:submit.prevent="confirmReject" class="space-y-4">
            <p class="text-sm text-slate-600">
                Akun <span class="font-bold text-slate-900">{{ $rejectingUserName }}</span> tidak akan dapat masuk ke OptiKOL.
            </p>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Alasan Penolakan (Opsional)</label>
                <input
                    type="text"
                    wire:model="rejectionReason"
                    placeholder="Contoh: Email tidak terdaftar sebagai tim atau kreator"
                    class="input input-bordered input-sm w-full text-sm"
                />
            </div>

            <div class="modal-action mt-5">
                <button type="button" wire:click="$set('showRejectModal', false)" class="btn btn-ghost btn-sm text-sm">Batal</button>
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="confirmReject"
                    class="btn btn-error btn-sm text-sm font-semibold text-white gap-1.5"
                >
                    <span wire:loading wire:target="confirmReject" class="loading loading-spinner loading-xs"></span>
                    Tolak Akun
                </button>
            </div>
        </form>
    </x-modal>
</div>
