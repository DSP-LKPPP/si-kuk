@props(['tone' => 'success'])

<div class="portal-flash is-{{ $tone }}" role="{{ $tone === 'error' ? 'alert' : 'status' }}">
    <span class="portal-flash-icon" aria-hidden="true"><x-portal.icon :name="$tone === 'error' ? 'alert' : 'check'" size="18" /></span>
    <span>{{ $slot }}</span>
</div>
