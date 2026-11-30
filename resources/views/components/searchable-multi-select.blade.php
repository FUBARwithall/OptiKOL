@props([
    'items' => [],
    'selected' => [],
    'model' => '',
    'label' => '',
    'placeholder' => 'Pilih...',
    'searchPlaceholder' => 'Cari item atau kategori...',
    'showPrice' => false,
])

<div
    x-data="{
        open: false,
        search: '',
        matches(name, category) {
            if (!this.search) return true;
            const q = this.search.toLowerCase();
            return (name && name.toLowerCase().includes(q)) || (category && category.toLowerCase().includes(q));
        }
    }"
    class="relative"
>
    @if($label)
        <label class="mb-1 block text-xs font-semibold text-slate-700">{{ $label }}</label>
    @endif

    <!-- Trigger Button -->
    <button
        type="button"
        @click="open = !open"
        class="flex min-h-[34px] w-full items-center justify-between gap-2 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-left text-xs transition hover:border-slate-400 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
    >
        <div class="flex flex-wrap items-center gap-1 overflow-hidden">
            @php
                $selectedItems = collect($items)->whereIn('id', $selected);
            @endphp

            @if($selectedItems->isEmpty())
                <span class="text-slate-400">{{ $placeholder }}</span>
            @elseif($selectedItems->count() <= 2)
                @foreach($selectedItems as $item)
                    <span class="inline-flex items-center gap-1 rounded bg-primary/10 px-1.5 py-0.5 text-[11px] font-semibold text-primary">
                        {{ $item->name }}
                    </span>
                @endforeach
            @else
                <span class="inline-flex items-center gap-1 rounded bg-primary/10 px-1.5 py-0.5 text-[11px] font-bold text-primary">
                    {{ $selectedItems->count() }} dipilih
                </span>
                <span class="truncate text-[11px] text-slate-600">
                    ({{ $selectedItems->pluck('name')->take(2)->implode(', ') }}...)
                </span>
            @endif
        </div>

        <svg class="h-4 w-4 shrink-0 text-slate-400 transition-transform duration-150" :class="open ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 10.94l3.71-3.71a.75.75 0 111.06 1.06l-4.24 4.25a.75.75 0 01-1.06 0L5.21 8.27a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
        </svg>
    </button>

    <!-- Dropdown Menu Flyout -->
    <div
        x-show="open"
        @click.outside="open = false"
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="absolute z-50 mt-1.5 w-full rounded-xl border border-slate-200 bg-white p-2 shadow-xl"
        style="display: none;"
    >
        <!-- Sticky Search Input -->
        <div class="relative mb-2">
            <input
                type="text"
                x-model="search"
                placeholder="{{ $searchPlaceholder }}"
                class="input input-bordered input-xs w-full pl-8 pr-7 text-xs"
                @keydown.escape="open = false"
            />
            <svg class="absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" />
            </svg>
            <button
                type="button"
                x-show="search"
                @click="search = ''"
                class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"
            >
                <svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor">
                    <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
                </svg>
            </button>
        </div>

        <!-- Scrollable Options List with Checkboxes -->
        <div class="max-h-56 space-y-1 overflow-y-auto pr-1">
            @forelse($items as $item)
                @php
                    $isChecked = in_array($item->id, $selected);
                @endphp
                <label
                    x-show="matches('{{ addslashes($item->name) }}', '{{ addslashes($item->category ?? '') }}')"
                    class="flex cursor-pointer items-start gap-2.5 rounded-lg p-1.5 transition hover:bg-slate-50 {{ $isChecked ? 'bg-primary/5' : '' }}"
                >
                    <input
                        type="checkbox"
                        value="{{ $item->id }}"
                        wire:model.live="{{ $model }}"
                        class="checkbox checkbox-primary checkbox-xs mt-0.5 rounded"
                    />
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-1.5">
                            <span class="truncate text-xs font-medium text-slate-800 {{ $isChecked ? 'font-semibold text-primary' : '' }}">
                                {{ $item->name }}
                            </span>
                            @if(!empty($item->category))
                                <span class="shrink-0 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-500">
                                    {{ $item->category }}
                                </span>
                            @endif
                        </div>
                        @if($showPrice && !empty($item->price))
                            <p class="text-[11px] font-mono text-slate-500">
                                Rp {{ number_format((float) $item->price, 0, ',', '.') }}
                            </p>
                        @elseif(!empty($item->description))
                            <p class="truncate text-[10px] text-slate-400">
                                {{ $item->description }}
                            </p>
                        @endif
                    </div>
                </label>
            @empty
                <div class="py-3 text-center text-xs text-slate-400">
                    Tidak ada data tersedia.
                </div>
            @endforelse
        </div>

        <!-- Dropdown Footer -->
        <div class="mt-2 flex items-center justify-between border-t border-slate-100 pt-2 text-[11px] text-slate-500">
            <span>{{ count($selected) }} terpilih</span>
            <button
                type="button"
                @click="open = false"
                class="font-semibold text-primary hover:underline"
            >
                Selesai
            </button>
        </div>
    </div>
</div>

