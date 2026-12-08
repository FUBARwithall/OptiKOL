<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component
{
    public string $password = '';
    public bool $confirmingUserDeletion = false;

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'password' => ['required', 'string', 'current_password'],
        ]);

        tap(Auth::user(), $logout(...))->delete();

        $this->redirect('/', navigate: true);
    }
}; ?>

<section>
    <div class="px-5 py-3.5 bg-rose-50/60 flex items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-bold text-rose-900">
                Hapus Akun
            </h2>
            <p class="text-xs text-rose-700/80 mt-0.5">
                Penghapusan akun bersifat permanen dan menghapus seluruh data akses Anda.
            </p>
        </div>

        <button
            type="button"
            wire:click="$set('confirmingUserDeletion', true)"
            class="btn btn-error btn-xs text-sm font-semibold text-white shrink-0"
        >
            Hapus Akun
        </button>
    </div>

    <x-modal wire:model="confirmingUserDeletion" class="backdrop-blur-sm" box-class="max-w-md">
        <form wire:submit="deleteUser" class="p-2">
            <h2 class="text-base font-bold text-slate-900">
                Yakin ingin menghapus akun?
            </h2>

            <p class="mt-1.5 text-sm text-slate-500 leading-relaxed">
                Seluruh data akun akan dihapus permanen. Masukkan kata sandi Anda untuk mengonfirmasi penghapusan.
            </p>

            <div class="mt-4">
                <label for="password" class="mb-1 block text-sm font-semibold text-slate-700">Kata Sandi</label>
                <input
                    wire:model="password"
                    id="password"
                    name="password"
                    type="password"
                    class="input input-bordered input-sm w-full text-sm text-slate-900"
                    placeholder="Masukkan kata sandi"
                />
                <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
            </div>

            <div class="mt-5 flex justify-end gap-2">
                <button type="button" wire:click="$set('confirmingUserDeletion', false)" class="btn btn-ghost btn-sm text-sm">
                    Batal
                </button>
                <button type="submit" class="btn btn-error btn-sm text-sm font-semibold text-white">
                    Ya, Hapus Akun
                </button>
            </div>
        </form>
    </x-modal>
</section>
