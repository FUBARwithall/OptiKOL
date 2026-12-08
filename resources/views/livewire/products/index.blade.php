<div class="space-y-6">
    {{-- HEADER & ACTIONS --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-slate-200/60">
        <div>
            <div class="flex items-center gap-2 text-xs font-mono tracking-wider text-slate-400 uppercase">
                <span>Master Data / Produk</span>
                <span>&middot;</span>
                <span class="font-bold text-slate-600">{{ $totalCount }} Produk</span>
            </div>
            <h1 class="text-2xl font-black tracking-tight text-slate-900 mt-1">
                Katalog Produk
            </h1>
            <p class="text-sm sm:text-sm text-slate-500 mt-0.5">
                Daftar produk sampel dan seeding yang direkomendasikan untuk kolaborasi dan kurasi KOL.
            </p>
        </div>

        <div class="flex items-center gap-2.5 self-start sm:self-auto">
            <x-button label="Tambah Produk" icon="o-plus" class="btn-primary btn-sm font-semibold shadow-xs" wire:click="openCreateModal" />
        </div>
    </div>

    {{-- KPI METRICS CARDS --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
        <x-stat-card label="Total Produk" :value="number_format($totalCount)" sub="Item katalog" />
        <x-stat-card label="Aktif" :value="number_format($activeCount)" sub="Tersedia untuk sampling" />
        <x-stat-card label="Kategori" :value="count($categories)" sub="Kategori lini produk" />
    </div>

    {{-- FILTER BAR --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
        <div class="flex flex-col sm:flex-row items-center gap-3">
            <div class="relative w-full sm:flex-1">
                <x-icon name="o-magnifying-glass" class="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama produk, SKU, kategori..."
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
                        <th class="py-3 px-4 text-left">Nama Produk</th>
                        <th class="py-3 px-4 text-center">SKU</th>
                        <th class="py-3 px-4 text-center">Kategori</th>
                        <th class="py-3 px-4 text-center">Harga Retail</th>
                        <th class="py-3 px-4 text-center">KOL Terkait</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm text-slate-600">
                    @forelse($products as $product)
                        <tr class="hover:bg-slate-50/50 transition-colors">
                            <td class="py-3 px-4 text-left">
                                <div class="flex items-center gap-3">
                                    @php $productImageUrl = $product->imageUrl(); @endphp
                                    @if($productImageUrl)
                                        <img src="{{ $productImageUrl }}" alt="{{ $product->name }}" class="h-10 w-10 shrink-0 rounded-lg object-cover border border-slate-200/80" />
                                    @else
                                        <div class="h-10 w-10 shrink-0 rounded-lg bg-slate-100 text-slate-400 border border-slate-200/80 flex items-center justify-center">
                                            <x-icon name="o-cube" class="w-4 h-4" />
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-900">{{ $product->name }}</div>
                                        @if($product->description)
                                            <div class="text-xs text-slate-400 truncate max-w-xs" title="{{ $product->description }}">
                                                {{ $product->description }}
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if($product->sku)
                                    <span class="font-mono text-xs font-bold text-slate-700 bg-slate-100 px-1.5 py-0.5 rounded">
                                        {{ $product->sku }}
                                    </span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                @if($product->category)
                                    <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">
                                        {{ $product->category }}
                                    </span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-mono font-bold text-slate-800 text-center">
                                {{ $product->price ? 'Rp' . number_format($product->price, 0, ',', '.') : '—' }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="font-mono text-sm {{ $product->kols_count > 0 ? 'text-primary font-bold' : 'text-slate-400' }}">
                                    {{ $product->kols_count }} KOL
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <button
                                    type="button"
                                    wire:click="toggleActive('{{ $product->id }}')"
                                    role="switch"
                                    aria-checked="{{ $product->is_active ? 'true' : 'false' }}"
                                    class="relative inline-flex h-4 w-7 flex-shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none {{ $product->is_active ? 'bg-primary' : 'bg-slate-200' }}"
                                    title="{{ $product->is_active ? 'Status: Aktif (Klik untuk nonaktifkan)' : 'Status: Nonaktif (Klik untuk aktifkan)' }}"
                                >
                                    <span class="pointer-events-none inline-block h-3 w-3 transform rounded-full bg-white shadow-xs transition duration-200 ease-in-out {{ $product->is_active ? 'translate-x-3' : 'translate-x-0' }}"></span>
                                </button>
                            </td>
                            <td class="py-3 px-4 text-right">
                                <div class="dropdown dropdown-end {{ ($loop->count > 3 && $loop->iteration > ($loop->count - 3)) ? 'dropdown-top' : '' }}">
                                    <button
                                        tabindex="0"
                                        type="button"
                                        class="btn btn-ghost btn-square btn-xs text-slate-500 hover:text-slate-800 hover:bg-slate-100"
                                        title="Menu Aksi"
                                        aria-label="Aksi untuk {{ $product->name }}"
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
                                                wire:click="openEditModal('{{ $product->id }}')"
                                                class="hover:text-primary text-slate-700"
                                            >
                                                <x-icon name="o-pencil-square" class="w-3.5 h-3.5 text-slate-500" />
                                                Edit Produk
                                            </button>
                                        </li>
                                        <div class="divider my-1"></div>
                                        <li>
                                            <button
                                                type="button"
                                                wire:click="confirmDelete('{{ $product->id }}')"
                                                class="hover:bg-rose-50 text-rose-600 hover:text-rose-700"
                                            >
                                                <x-icon name="o-trash" class="w-3.5 h-3.5" />
                                                Hapus Produk
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400">
                                Tidak ada data produk yang cocok dengan pencarian.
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
                @if($products->total() > 0)
                    Menampilkan <span class="font-bold text-slate-800">{{ $products->firstItem() }}</span>–<span class="font-bold text-slate-800">{{ $products->lastItem() }}</span> dari <span class="font-bold text-slate-800">{{ $products->total() }}</span> produk
                @else
                    Menampilkan <span class="font-bold text-slate-800">0</span> produk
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

                @if($products->hasPages())
                    <div class="h-4 w-px bg-slate-200 hidden sm:block"></div>

                    {{-- Clean Custom Pagination Buttons --}}
                    {{ $products->links('livewire.components.pagination', data: ['scrollTo' => false]) }}
                @endif
            </div>
        </div>
    </div>

    {{-- CREATE / EDIT MODAL --}}
    <x-modal wire:model="showModal" class="backdrop-blur-sm" box-class="max-w-md">
        <div class="p-2">
            <h3 class="text-base font-bold text-slate-900 pb-2 border-b border-slate-100">
                {{ $isEditing ? 'Edit Produk' : 'Tambah Produk Baru' }}
            </h3>

            <form wire:submit="save" class="mt-4 space-y-4">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1.5">Foto Produk</label>
                    <div class="flex items-center gap-3">
                        @if ($image && method_exists($image, 'isPreviewable') && $image->isPreviewable())
                            <img src="{{ $image->temporaryUrl() }}" alt="Preview Produk" class="h-14 w-14 rounded-xl object-cover border border-slate-200" />
                        @elseif ($existingImageUrl)
                            <img src="{{ $existingImageUrl }}" alt="Foto Produk" class="h-14 w-14 rounded-xl object-cover border border-slate-200" />
                        @else
                            <div class="h-14 w-14 rounded-xl bg-slate-100 text-slate-400 border border-slate-200 flex items-center justify-center">
                                <x-icon name="o-photo" class="w-6 h-6" />
                            </div>
                        @endif
                        <div class="flex flex-wrap items-center gap-2">
                            <label for="product-image-upload" class="btn btn-outline btn-xs cursor-pointer">
                                Pilih Gambar
                            </label>
                            <input wire:model="image" id="product-image-upload" type="file" accept="image/png,image/jpeg,image/webp" class="hidden" />
                            @if ($image || $existingImageUrl)
                                <button type="button" wire:click="removeImage" class="btn btn-ghost btn-xs text-rose-600">
                                    Hapus
                                </button>
                            @endif
                        </div>
                    </div>
                    <p class="text-xs text-slate-400 mt-1">JPG, PNG, atau WebP maks 2 MB.</p>
                    @error('image') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1">Nama Produk *</label>
                    <input
                        type="text"
                        wire:model="name"
                        placeholder="mis. Gaesa Backpack 20L"
                        class="input input-bordered input-sm w-full text-sm"
                    />
                    @error('name') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1">SKU</label>
                        <input
                            type="text"
                            wire:model="sku"
                            placeholder="TRC-BP-GAESA"
                            class="input input-bordered input-sm w-full text-sm font-mono"
                        />
                        @error('sku') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-1">Kategori</label>
                        <input
                            type="text"
                            wire:model="category"
                            placeholder="Backpack / Waistbag"
                            class="input input-bordered input-sm w-full text-sm"
                        />
                        @error('category') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1">Harga Retail (Rp)</label>
                    <input
                        type="number"
                        wire:model="price"
                        placeholder="389000"
                        class="input input-bordered input-sm w-full text-sm font-mono"
                    />
                    @error('price') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-1">Deskripsi</label>
                    <textarea
                        wire:model="description"
                        rows="3"
                        placeholder="Keterangan singkat fitur tas / produk..."
                        class="textarea textarea-bordered textarea-sm w-full text-sm"
                    ></textarea>
                    @error('description') <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div class="flex items-center gap-2 pt-1">
                    <input
                        type="checkbox"
                        id="product_is_active"
                        wire:model="is_active"
                        class="checkbox checkbox-primary checkbox-sm"
                    />
                    <label for="product_is_active" class="text-sm font-semibold text-slate-700 cursor-pointer">
                        Status Aktif (dapat dipilih sebagai produk sampling KOL)
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" wire:click="$set('showModal', false)" class="btn btn-ghost btn-sm text-sm">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm text-sm font-bold">
                        {{ $isEditing ? 'Simpan Perubahan' : 'Tambahkan Produk' }}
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
            <h3 class="text-base font-bold text-slate-900">Hapus Produk?</h3>
            <p class="text-sm text-slate-500 mt-1">
                Apakah Anda yakin ingin menghapus produk <strong class="text-slate-800">{{ $deletingName }}</strong>?
            </p>

            @if($deletingKolCount > 0)
                <div class="mt-3 rounded-lg bg-amber-50 border border-amber-200/80 p-2 text-xs text-amber-800 text-left">
                    <span class="font-bold">Perhatian:</span> Produk ini sedang terhubung ke <strong>{{ $deletingKolCount }} KOL</strong> sebagai produk rekomendasi/sampling.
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

