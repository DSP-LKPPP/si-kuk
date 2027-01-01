@php
    use App\Support\RespondentType;

    /** @var \App\Models\SurveyClusterScheme $record */
    $record = $getRecord();
    $status = match (true) {
        ! $record->is_active => ['key' => 'off', 'label' => 'Nonaktif'],
        $record->forms_count === 0 => ['key' => 'draft', 'label' => 'Belum dipakai'],
        default => ['key' => 'live', 'label' => 'Dipakai'],
    };
    $facts = [
        'Kluster' => $record->clusters_count,
        'Pertanyaan' => number_format((int) $record->clustered_questions_count, 0, ',', '.'),
        'Template' => $record->forms_count,
    ];
@endphp

<article class="kuk-template is-{{ $status['key'] }}">
    <header class="kuk-template-head">
        <span class="kuk-template-icon">{{ \Filament\Support\generate_icon_html(RespondentType::icon($record->audience)) }}</span>
        <span class="kuk-template-role">{{ $record->audienceLabel() }}</span>
        <span class="kuk-template-status">{{ $status['label'] }}</span>
    </header>
    <h3>{{ $record->name }}</h3>
    <p class="kuk-template-usage is-clamped" title="{{ $record->clusters->pluck('name')->implode(', ') }}">{{ $record->clusters->pluck('name')->implode(', ') ?: 'Belum ada kluster' }}</p>
    <dl>
        @foreach($facts as $label => $value)
            <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
        @endforeach
    </dl>
    <p class="kuk-template-note">
        @if($record->forms_count === 0)
            Pilih kluster ini di pengaturan template kuesioner.
        @elseif($record->unclustered_questions_count > 0)
            <strong>{{ $record->unclustered_questions_count }} pertanyaan di luar kluster</strong>
        @else
            Semua pertanyaan sudah masuk kluster
        @endif
    </p>
</article>
