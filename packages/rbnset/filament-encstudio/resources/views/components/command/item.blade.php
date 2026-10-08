@props(['url','icon'=>'heroicon-m-document-text','label','meta'=>null,'favorite'=>false,'favoriteAction'=>null,'rememberAction'=>null])
<div {{ $attributes->class(['enc-command-item']) }} role="option" aria-selected="false">
    <a href="{{ $url }}" class="enc-command-item-link" @if($rememberAction) x-on:click="remember(@js($rememberAction))" @endif>
        <span class="enc-command-item-icon"><x-filament::icon :icon="$icon" class="h-4 w-4" /></span>
        <span class="enc-command-item-copy"><strong>{{ $label }}</strong>@if($meta)<small>{{ $meta }}</small>@endif</span>
    </a>
    @if($favoriteAction)<button type="button" class="enc-command-item-favorite {{ $favorite ? 'is-active' : '' }}" x-on:click.stop.prevent="toggleFavorite(@js($favoriteAction))" aria-pressed="{{ $favorite ? 'true' : 'false' }}" aria-label="{{ $favorite ? __('Hapus dari favorit') : __('Tambahkan ke favorit') }}" title="{{ $favorite ? __('Hapus dari favorit') : __('Tambahkan ke favorit') }}"><x-filament::icon :icon="$favorite ? 'heroicon-s-star' : 'heroicon-m-star'" class="h-4 w-4" /></button>@endif
    <span class="enc-command-item-hint">↵</span>
</div>
