<div class="space-y-6">
    {{-- HEADER & ACTIONS --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 text-xs font-mono tracking-wider text-slate-400 uppercase">
                <span>Master Data / Persona</span>
                <span>&middot;</span>
                <span class="font-bold text-slate-600">{{ $totalCount }} Persona</span>
            </div>
            <h1 class="text-2xl font-black tracking-tight text-slate-900 mt-1">
                Katalog Persona KOL
            </h1>
            <p class="text-sm sm:text-sm text-slate-500 mt-0.5">
                Daftar persona target audiens untuk mencocokkan kreator dengan karakter produk.
            </p>
        </div>

        <div class="flex items-center gap-2.5 self-start sm:self-auto">
            <x-button label="Tambah Persona" icon="o-plus" class="btn-primary btn-sm font-semibold shadow-xs" wire:click="openCreateModal" />
        </div>
    </div>

    {{-- KPI METRICS CARDS --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
        <x-stat-card label="Total Persona" :value="number_format($totalCount)" sub="Tersedia dalam kurasi" />
        <x-stat-card label="Aktif" :value="number_format($activeCount)" sub="Bisa dipilih untuk KOL" />
        <x-stat-card label="Kategori" :value="count($categories)" sub="Segmen pasar" />
    </div>

    {{-- FILTER BAR --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
        <div class="flex flex-col sm:flex-row items-center gap-3">
            <div class="relative w-full sm:flex-1">
                <x-icon name="o-magnifying-glass" class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama persona, kategori, deskripsi..."
                    class="input input-bordered input-sm w-full pl-9 text-sm"
                />
            </div>

            <div class="flex items-center gap-2 w-full sm:w-auto">
                <select wire:model.live="categoryFilter" class="select select-bordered select-sm text-sm">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}">{{ $cat }}</option>
                    @endforeach
                </select>

                <select wire:model.live="statusFilter" class="select select-bordered select-sm text-sm">
                    <option value="">Semua Status</option>
                    <option value="1">Aktif</option>
                    <option value="0">Nonaktif</option>
                </select>
            </div>
        </div>
    </div>

    {{-- TABLE --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white shadow-2xs overflow-visible">
        <div class="overflow-x-auto lg:overflow-visible">
            <table class="table table-sm w-full">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/75 text-xs font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-4 text-left">Nama Persona</th>
                        <th class="py-3 px-4 text-center">Kategori</th>
                        <th class="py-3 px-4 text-center">Deskripsi</th>
                        <th class="py-3 px-4 text-center">KOL Terkait</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm text-slate-600">
                    @forelse($personas as $persona)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="py-3 px-4 font-bold text-slate-900 text-left">
                                {{ $persona->name }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if($persona->category)
                                    <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">
                                        {{ $persona->category }}
                                    </span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 max-w-xs text-slate-500 truncate text-center" title="{{ $persona->description }}">
                                {{ $persona->description ?: '—' }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="font-mono text-sm {{ $persona->kols_count > 0 ? 'text-primary font-bold' : 'text-slate-400' }}">
                                    {{ $persona->kols_count }} KOL
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <button
                                    type="button"
                                    wire:click="toggleActive('{{ $persona->id }}')"
                                    role="switch"
                                    aria-checked="{{ $persona->is_active ? 'true' : 'false' }}"
                                    class="relative inline-flex h-4 w-7 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none {{ $persona->is_active ? 'bg-primary' : 'bg-slate-200' }}"
                                    title="{{ $persona->is_active ? 'Status: Aktif (Klik untuk nonaktifkan)' : 'Status: Nonaktif (Klik untuk aktifkan)' }}"
                                >
                                    <span class="pointer-events-none inline-block h-3 w-3 transform rounded-full bg-white shadow-xs transition duration-200 ease-in-out {{ $persona->is_active ? 'translate-x-3' : 'translate-x-0' }}"></span>
                                </button>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <div class="dropdown dropdown-end {{ ($loop->count > 3 && $loop->iteration > ($loop->count - 3)) ? 'dropdown-top' : '' }}">
                                    <button
                                        tabindex="0"
                                        type="button"
                                        class="btn btn-ghost btn-square btn-xs text-slate-500 hover:text-slate-800 hover:bg-slate-100"
                                        title="Menu Aksi"
                                        aria-label="Aksi untuk {{ $persona->name }}"
                                    >
                                        <x-icon name="o-ellipsis-vertical" class="w-4 h-4" />
                                    </button>
                                    <ul
                                        tabindex="0"
                                        class="dropdown-content z-50 menu p-1.5 shadow-xl bg-white rounded-xl border border-slate-200/80 w-44 text-sm font-medium space-y-0.5"
                                    >
                                        <li>
                                            <button
                                                type="button"
                                                wire:click="openEditModal('{{ $persona->id }}')"
                                                class="hover:text-primary text-slate-700"
                                            >
                                                <x-icon name="o-pencil-square" class="w-3.5 h-3.5 text-slate-500" />
                                                Edit Persona
                                            </button>
                                        </li>
                                        <div class="divider my-1"></div>
                                        <li>
                                            <button
                                                type="button"
                                                wire:click="confirmDelete('{{ $persona->id }}')"
                                                class="hover:bg-rose-50 text-rose-600 hover:text-rose-700"
                                            >
                                                <x-icon name="o-trash" class="w-3.5 h-3.5" />
                                                Hapus Persona
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">
                                Tidak ada data persona yang cocok dengan pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- TABLE FOOTER: PAGINATION & ROWS-PER-PAGE --}}
        <div class="px-5 py-3 border-t border-slate-200/80 bg-slate-50/60 flex flex-col sm:flex-row items-center justify-between gap-3.5 select-none">
            {{-- Left: Item Counts --}}
            <div class="text-sm text-slate-500 font-medium">
                @if($personas->total() > 0)
                    Menampilkan <span class="font-bold text-slate-800">{{ $personas->firstItem() }}</span>–<span class="font-bold text-slate-800">{{ $personas->lastItem() }}</span> dari <span class="font-bold text-slate-800">{{ $personas->total() }}</span> persona
                @else
                    Menampilkan <span class="font-bold text-slate-800">0</span> persona
                @endif
            </div>

            {{-- Right: Per-Page Selector & Pagination Controls --}}
            <div class="flex flex-wrap items-center gap-3 sm:gap-4">
                {{-- Per Page Selector --}}
                <div class="flex items-center gap-2 text-sm text-slate-500">
                    <span class="font-medium">Baris per halaman:</span>
                    <select
                        wire:model.live="perPage"
                        class="select select-bordered select-xs h-8 pl-2.5 pr-7 text-sm font-semibold text-slate-700 bg-white"
                    >
                        <option value="5">5</option>
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                    </select>
                </div>

                @if($personas->hasPages())
                    <div class="h-4 w-px bg-slate-200 hidden sm:block"></div>

                    {{-- Clean Custom Pagination Buttons --}}
                    {{ $personas->links('livewire.components.pagination', data: ['scrollTo' => false]) }}
                @endif
            </div>
        </div>
    </div>

    {{-- CREATE / EDIT MODAL --}}
    <x-modal wire:model="showModal" class="backdrop-blur-sm" box-class="max-w-md">
        <div class="p-2">
            <h3 class="text-base font-bold text-slate-900 pb-2 border-b border-slate-100">
                {{ $isEditing ? 'Edit Persona' : 'Tambah Persona Baru' }}
            </h3>

            <form wire:submit="save" class="mt-4 space-y-4">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1">Nama Persona *</label>
                    <input
                        type="text"
                        wire:model="name"
                        placeholder="mis. Motovlog & Automotive"
                        class="input input-bordered input-sm w-full text-sm"
                    />
                    @error('name') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1">Kategori</label>
                    <input
                        type="text"
                        wire:model="category"
                        placeholder="mis. Automotive, Lifestyle, Fashion"
                        class="input input-bordered input-sm w-full text-sm"
                    />
                    @error('category') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1">Deskripsi</label>
                    <textarea
                        wire:model="description"
                        rows="3"
                        placeholder="Keterangan singkat karakter atau tipe audiens persona ini..."
                        class="textarea textarea-bordered textarea-sm w-full text-sm"
                    ></textarea>
                    @error('description') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div class="flex items-center gap-2 pt-1">
                    <input
                        type="checkbox"
                        id="persona_is_active"
                        wire:model="is_active"
                        class="checkbox checkbox-primary checkbox-sm"
                    />
                    <label for="persona_is_active" class="text-sm font-semibold text-slate-700 cursor-pointer">
                        Status Aktif (dapat dipilih pada form kurasi KOL)
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" wire:click="$set('showModal', false)" class="btn btn-ghost btn-sm text-sm">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm text-sm font-bold">
                        {{ $isEditing ? 'Simpan Perubahan' : 'Tambahkan Persona' }}
                    </button>
                </div>
            </form>
        </div>
    </x-modal>

    {{-- DELETE CONFIRMATION MODAL --}}
    <x-modal wire:model="showDeleteModal" class="backdrop-blur-sm" box-class="max-w-sm">
        <div class="p-2 text-center">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-100 text-rose-600 mb-3">
                <x-icon name="o-exclamation-triangle" class="h-6 w-6" />
            </div>
            <h3 class="text-base font-bold text-slate-900">Hapus Persona?</h3>
            <p class="text-sm text-slate-500 mt-1">
                Apakah Anda yakin ingin menghapus persona <strong class="text-slate-800">{{ $deletingName }}</strong>?
            </p>

            @if($deletingKolCount > 0)
                <div class="mt-3 rounded-lg bg-amber-50 border border-amber-200/80 p-2 text-xs text-amber-800 text-left">
                    <span class="font-bold">Perhatian:</span> Persona ini sedang terhubung ke <strong>{{ $deletingKolCount }} KOL</strong>. Menghapusnya akan memutuskan relasi persona pada KOL tersebut.
                </div>
            @endif

            <div class="flex items-center justify-center gap-2 mt-5">
                <button type="button" wire:click="$set('showDeleteModal', false)" class="btn btn-ghost btn-sm text-sm">
                    Batal
                </button>
                <button type="button" wire:click="delete" class="btn btn-error btn-sm text-sm text-white font-bold">
                    Ya, Hapus
                </button>
            </div>
        </div>
    </x-modal>
</div>

