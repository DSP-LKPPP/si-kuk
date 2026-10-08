@props(['value' => null, 'selected' => false, 'icon' => null, 'label' => '', 'description' => '', 'variant' => 'segment'])
<button type="button" {{ $attributes->class(['enc-choice','enc-choice-'.$variant,'is-selected'=>$selected]) }} @if($value !== null) data-enc-choice-value="{{ $value }}" @endif aria-pressed="{{ $selected ? 'true' : 'false' }}">
    @if($icon)<span class="enc-choice-icon" aria-hidden="true"><x-filament::icon :icon="$icon" class="h-4 w-4" /></span>@endif
    <span class="enc-choice-copy"><strong>{{ $label }}</strong>@if($description)<small>{{ $description }}</small>@endif</span>
    @if($selected)<span class="enc-choice-indicator" aria-hidden="true"><x-filament::icon icon="heroicon-m-check" class="h-4 w-4" /></span>@endif
</button>
