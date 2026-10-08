<div {{ $attributes->class(['enc-skeleton-table']) }} aria-hidden="true">
    @for ($row = 0; $row < ($rows ?? 5); $row++)
        <div class="enc-skeleton-row">
            @for ($column = 0; $column < ($columns ?? 4); $column++)
                <span class="enc-skeleton-block {{ $column === 0 ? 'is-short' : '' }}"></span>
            @endfor
        </div>
    @endfor
</div>
