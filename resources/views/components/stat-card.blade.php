@props([
    'label',
    'value',
    'sub' => null,
])

<div {{ $attributes->merge(['class' => 'rounded-xl border border-slate-200/90 bg-white p-3.5 text-center shadow-2xs hover:border-slate-300 transition-all']) }}>
    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">{{ $label }}</span>
    <div class="mt-1 font-mono text-xl sm:text-2xl font-black text-slate-900">{{ $value }}</div>
    @if($sub)
        <p class="mt-0.5 text-[10px] text-slate-400">{{ $sub }}</p>
    @endif
</div>
