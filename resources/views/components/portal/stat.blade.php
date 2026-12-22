@props(['icon', 'label'])
{{-- One number with its label, for the row at the top of an overview. --}}
<div {{ $attributes->class('portal-stat') }}>
    <span class="portal-chip"><x-dynamic-component :component="'heroicon-o-'.$icon" /></span>
    <div class="min-w-0">
        <p class="portal-stat-label">{{ $label }}</p>
        <p class="portal-stat-value">{{ $slot }}</p>
    </div>
</div>
