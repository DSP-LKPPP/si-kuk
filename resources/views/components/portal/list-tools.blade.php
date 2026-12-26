@props(['filters', 'label', 'placeholder' => 'Cari nama kegiatan', 'searchable' => true])

{{-- Penyaring daftar yang dijalankan portal-list.js. $filters berisi daftar ['key', 'label', 'count']. --}}
@if($filters->isNotEmpty() || $searchable)
    <div {{ $attributes->class('portal-tools') }} data-list-tools hidden>
        @if($filters->isNotEmpty())
            <div class="portal-chips" role="group" aria-label="{{ $label }}">
                <button type="button" data-filter="all" aria-pressed="true">Semua</button>
                @foreach($filters as $filter)
                    <button type="button" data-filter="{{ $filter['key'] }}" aria-pressed="false">{{ $filter['label'] }} <span>{{ $filter['count'] }}</span></button>
                @endforeach
            </div>
        @endif
        @if($searchable)
            <label class="portal-search"><x-portal.icon name="search" size="17" /><input type="search" placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}" data-list-search></label>
        @endif
    </div>
@endif
