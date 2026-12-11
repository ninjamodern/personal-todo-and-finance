@props([
    'wallet',
    'size' => 'md', // sm, md, lg
])

@php
    $meta = $wallet->iconMeta();
    $sizeClasses = match ($size) {
        'sm' => 'w-6 h-6 rounded-md text-[8px]',
        'lg' => 'w-11 h-11 rounded-xl text-[11px]',
        default => 'w-9 h-9 rounded-xl text-[10px]',
    };
    $svgSize = match ($size) {
        'sm' => 'w-3.5 h-3.5',
        'lg' => 'w-6 h-6',
        default => 'w-5 h-5',
    };
@endphp

<div
    class="{{ $sizeClasses }} shrink-0 inline-flex items-center justify-center font-extrabold tracking-tight shadow-xs relative overflow-hidden select-none"
    style="background-color: {{ $meta['bg'] }}; color: {{ $meta['text'] }};"
    title="{{ $wallet->name }}"
>
    @if ($meta['kind'] === 'brand')
        @if (! empty($meta['accent']))
            <span class="absolute bottom-0 inset-x-0 h-1 opacity-90" style="background-color: {{ $meta['accent'] }};"></span>
        @endif
        <span class="leading-none">{{ $meta['code'] }}</span>
    @elseif ($meta['kind'] === 'cash')
        {{-- Banknote / Cash Icon --}}
        <svg class="{{ $svgSize }}" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
            <rect x="2.5" y="6" width="19" height="12" rx="2.2" />
            <circle cx="12" cy="12" r="2.7" />
            <path stroke-linecap="round" d="M6 9.5h.01M18 14.5h.01" />
        </svg>
    @elseif ($meta['kind'] === 'ewallet')
        {{-- E-Wallet / Mobile Pay Icon --}}
        <svg class="{{ $svgSize }}" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
            <rect x="6" y="2.5" width="12" height="19" rx="2.5" />
            <path stroke-linecap="round" d="M10 17.5h4" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 10.5l1.8 1.8 3.2-3.3" />
        </svg>
    @else
        {{-- Generic Bank Icon --}}
        <svg class="{{ $svgSize }}" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M4 10l8-5 8 5M5 10v8m4-8v8m6-8v8m4-8v8M3 18h18" />
        </svg>
    @endif
</div>
