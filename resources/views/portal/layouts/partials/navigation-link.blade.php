<a href="{{ $item['href'] }}" class="portal-nav-link" @if ($item['active']) aria-current="page" @endif>
    <x-dynamic-component :component="'heroicon-o-'.$item['icon']"/>
    {{ $item['label'] }}
</a>
