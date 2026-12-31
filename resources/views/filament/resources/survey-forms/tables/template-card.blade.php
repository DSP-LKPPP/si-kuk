@php
    use App\Support\RespondentType;
    use Filament\Support\Icons\Heroicon;

    /** @var \App\Models\SurveyForm $record */
    $record = $getRecord();
    $latest = $record->latestVersion;
    $published = $record->publishedVersion;
    $shown = $published ?? $latest;
    $status = match (true) {
        ! $record->is_active => ['key' => 'off', 'label' => 'Nonaktif'],
        $published === null => ['key' => 'draft', 'label' => 'Belum tayang'],
        default => ['key' => 'live', 'label' => 'Tayang'],
    };
    $icon = match ($record->audience) {
        RespondentType::PENGAWAS => Heroicon::OutlinedEye,
        RespondentType::PELAKSANA => Heroicon::OutlinedBuildingOffice2,
        RespondentType::ASESOR => Heroicon::OutlinedClipboardDocumentCheck,
        RespondentType::TIM_LAYANAN => Heroicon::OutlinedLifebuoy,
        default => Heroicon::OutlinedAcademicCap,
    };
    $facts = [
        'Pertanyaan' => number_format((int) $shown?->questions_count, 0, ',', '.'),
        'Jawaban' => number_format((int) $record->submissions_count, 0, ',', '.'),
        'Versi' => $shown?->version ?? '–',
    ];
@endphp

<article class="kuk-template is-{{ $status['key'] }}">
    <header class="kuk-template-head">
        <span class="kuk-template-icon">{{ \Filament\Support\generate_icon_html($icon) }}</span>
        <span class="kuk-template-role">{{ RespondentType::label($record->audience) }}</span>
        <span class="kuk-template-status">{{ $status['label'] }}</span>
    </header>
    <h3>{{ $record->name }}</h3>
    <p class="kuk-template-usage">{{ $record->assessment_session_id === null ? $record->tukLabel() : $record->usageLabel() }}</p>
    <dl>
        @foreach($facts as $label => $value)
            <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
        @endforeach
    </dl>
    <p class="kuk-template-note">
        @if($published !== null && $latest->status === 'draft')
            <strong>Draf versi {{ $latest->version }} belum dipublikasikan</strong>
        @else
            Diubah {{ $record->updated_at?->diffForHumans() }}
        @endif
    </p>
</article>
