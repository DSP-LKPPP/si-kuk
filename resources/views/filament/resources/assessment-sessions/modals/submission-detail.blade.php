@php
    if ($submission->exists) {
        $submission->loadMissing([
            'formVersion.form',
            'formVersion.sections.questions.options',
            'answers.question.section',
            'answers.options',
            'assessmentSession',
            'issue',
        ]);
    }

    $formName = $submission->formVersion?->form?->name ?: 'Kuesioner KUK';
    $sessionName = $submission->assessmentSession?->name;
    $respondentTypeLabel = match ($submission->respondent_type) {
        'peserta' => 'Peserta',
        'pengawas' => 'Pengawas',
        'pelaksana' => 'Penyelenggara',
        'asesor' => 'Asesor',
        'tim_layanan' => 'Tim Layanan',
        default => ucfirst((string) $submission->respondent_type ?: 'Responden'),
    };
    $statusLabel = match ($submission->status) {
        'submitted' => 'Selesai',
        'draft' => 'Draft',
        App\Models\SurveySubmission::STATUS_AWAITING_EXAM => 'Menunggu data ujian',
        'voided' => 'Dibatalkan',
        default => ucfirst((string) $submission->status ?: 'Selesai'),
    };
    $statusTone = match ($submission->status) {
        'submitted' => 'emerald',
        'voided' => 'rose',
        default => 'amber',
    };

    $typeLabels = [
        'text' => 'Jawaban singkat',
        'textarea' => 'Paragraf',
        'radio' => 'Pilihan ganda',
        'select' => 'Drop-down',
        'checkbox' => 'Kotak centang',
        'linear_scale' => 'Skala linear',
        'rating' => 'Rating',
        'number' => 'Angka',
        'date' => 'Tanggal',
        'time' => 'Waktu',
        'multiple_grid' => 'Kisi pilihan ganda',
        'checkbox_grid' => 'Kisi kotak centang',
        'file' => 'File',
    ];

    $answersByQuestionId = $submission->answers->keyBy('survey_question_id');

    $groupedSections = [];
    $seenQuestionIds = [];

    foreach ($submission->formVersion?->sections ?? [] as $section) {
        $items = [];
        foreach ($section->questions ?? [] as $question) {
            $seenQuestionIds[$question->id] = true;
            $items[] = [
                'question' => $question,
                'answer' => $answersByQuestionId->get($question->id),
            ];
        }
        if (count($items) > 0) {
            $groupedSections[] = [
                'title' => $section->title ?: 'Daftar Pertanyaan',
                'description' => $section->description,
                'items' => $items,
            ];
        }
    }

    $unassignedItems = [];
    foreach ($submission->answers->sortBy(fn ($ans) => $ans->question?->sort_order ?? $ans->id) as $answer) {
        $qId = $answer->survey_question_id;
        if ($qId && isset($seenQuestionIds[$qId])) {
            continue;
        }
        $unassignedItems[] = [
            'question' => $answer->question,
            'answer' => $answer,
        ];
    }

    if (count($unassignedItems) > 0) {
        $groupedSections[] = [
            'title' => count($groupedSections) > 0 ? 'Pertanyaan Lainnya' : 'Daftar Pertanyaan & Jawaban',
            'description' => null,
            'items' => $unassignedItems,
        ];
    }

    $totalQuestions = collect($groupedSections)->sum(fn (array $sec): int => count($sec['items']));
    $answeredCount = $submission->answers->filter(function ($ans): bool {
        return ($ans->value_text !== null && trim((string) $ans->value_text) !== '')
            || $ans->value_number !== null
            || $ans->value_boolean !== null
            || $ans->value_date !== null
            || $ans->value_datetime !== null
            || (! empty($ans->value_json));
    })->count();

    $metadata = is_array($submission->metadata) ? $submission->metadata : [];
    $structuredFields = [
        'Pelaksana / Data Pelaksanaan' => $submission->execution_label ?: ($metadata['pelaksana'] ?? $metadata['execution_type'] ?? null),
        'NIK / NIP' => \App\Support\IdentityNumberDisplay::forCurrentUser($submission->identity_number ?: ($metadata['identity_number'] ?? null)),
        'Tanggal Pelaksanaan' => $submission->assessment_date?->format('d M Y') ?: ($metadata['assessment_date'] ?? null),
        'Lokasi Ujian / TUK' => $submission->location ?: ($metadata['location'] ?? null),
        'Asal Instansi' => $submission->institution ?: ($metadata['institution'] ?? null),
        'Usia' => $submission->age_group ?: ($metadata['age_group'] ?? null),
        'Pekerjaan' => $submission->occupation ?: ($metadata['occupation'] ?? null),
        'Pendidikan Terakhir' => $submission->education ?: ($metadata['education'] ?? null),
        'Pengawas Ujian' => $submission->main_proctor_name ?: ($metadata['main_proctor'] ?? null),
        'Pengajar / Fasilitator' => $submission->facilitator_name ?: ($metadata['facilitator'] ?? null),
    ];
    $displayMetadata = [];
    foreach ($structuredFields as $label => $value) {
        if (! empty($value)) {
            $displayMetadata[$label] = (string) $value;
        }
    }
    $issueRecord = $submission->relationLoaded('issue') ? $submission->getRelation('issue') : null;
    $hasIssue = (bool) ($submission->has_issue || $issueRecord?->has_issue);
    $issueHandler = $issueRecord?->issue_handler_name ?: ($metadata['issue_proctor'] ?? null);
    $issueNotes = $issueRecord?->issue_description ?: (! empty($metadata['issue_notes']) ? trim((string) $metadata['issue_notes']) : null);

    $questionCounter = 0;
@endphp

<div class="kuk-sub-detail">
    <style>
        .kuk-sub-detail {
            --ksd-bg: #ffffff;
            --ksd-soft: #f8faff;
            --ksd-ink: #172b4d;
            --ksd-muted: #64748b;
            --ksd-line: #e2e8f0;
            --ksd-brand: var(--enc-brand-primary, #315ee7);
            color: var(--ksd-ink);
            display: grid;
            gap: 16px;
        }
        .dark .kuk-sub-detail,
        html.dark .kuk-sub-detail {
            --ksd-bg: #151f32;
            --ksd-soft: #101827;
            --ksd-ink: #f1f5f9;
            --ksd-muted: #94a3b8;
            --ksd-line: #293548;
        }
        .ksd-hero {
            padding: 18px 20px;
            border: 1px solid var(--ksd-line);
            border-radius: 16px;
            background: linear-gradient(135deg, color-mix(in srgb, var(--ksd-brand) 7%, var(--ksd-bg)), var(--ksd-bg));
            display: grid;
            gap: 14px;
        }
        .ksd-hero-top {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
        }
        .ksd-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--ksd-brand);
        }
        .ksd-name {
            margin: 4px 0 2px;
            font-size: 18px;
            font-weight: 800;
            color: var(--ksd-ink);
            line-height: 1.3;
        }
        .ksd-sub {
            margin: 0;
            font-size: 12px;
            color: var(--ksd-muted);
        }
        .ksd-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            align-items: center;
        }
        .ksd-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
        }
        .ksd-badge-blue { background: #e8f0fe; color: #1d4ed8; }
        .ksd-badge-emerald { background: #dcfce7; color: #15803d; }
        .ksd-badge-amber { background: #fef3c7; color: #b45309; }
        .ksd-badge-rose { background: #ffe4e6; color: #be123c; }
        .dark .ksd-badge-blue { background: #1e3a8a; color: #bfdbfe; }
        .dark .ksd-badge-emerald { background: #064e3b; color: #a7f3d0; }
        .dark .ksd-badge-amber { background: #78350f; color: #fde68a; }
        .dark .ksd-badge-rose { background: #881337; color: #fecdd3; }
        .ksd-meta-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
        }
        .ksd-meta-item {
            padding: 11px 13px;
            border: 1px solid var(--ksd-line);
            border-radius: 12px;
            background: var(--ksd-bg);
            min-width: 0;
        }
        .ksd-meta-item small {
            display: block;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--ksd-muted);
        }
        .ksd-meta-item strong {
            display: block;
            margin-top: 4px;
            font-size: 12px;
            font-weight: 700;
            color: var(--ksd-ink);
            overflow-wrap: anywhere;
        }
        .ksd-extra-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            padding-top: 4px;
        }
        .ksd-extra-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 10px;
            border: 1px solid var(--ksd-line);
            border-radius: 8px;
            background: var(--ksd-bg);
            font-size: 11px;
            color: var(--ksd-muted);
        }
        .ksd-extra-chip strong {
            color: var(--ksd-ink);
        }
        .ksd-section {
            border: 1px solid var(--ksd-line);
            border-radius: 16px;
            background: var(--ksd-bg);
            overflow: hidden;
        }
        .ksd-section-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px 18px;
            background: var(--ksd-soft);
            border-bottom: 1px solid var(--ksd-line);
        }
        .ksd-section-head h3 {
            margin: 0;
            font-size: 14px;
            font-weight: 800;
            color: var(--ksd-ink);
        }
        .ksd-section-head p {
            margin: 3px 0 0;
            font-size: 11px;
            color: var(--ksd-muted);
        }
        .ksd-section-count {
            padding: 4px 9px;
            border-radius: 999px;
            border: 1px solid var(--ksd-line);
            background: var(--ksd-bg);
            font-size: 10px;
            font-weight: 700;
            color: var(--ksd-muted);
            white-space: nowrap;
        }
        .ksd-qa-list {
            display: grid;
        }
        .ksd-qa-card {
            padding: 16px 18px;
            border-bottom: 1px solid var(--ksd-line);
            display: grid;
            gap: 11px;
        }
        .ksd-qa-card:last-child {
            border-bottom: 0;
        }
        .ksd-q-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
        }
        .ksd-q-title-wrap {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            min-width: 0;
            flex: 1;
        }
        .ksd-q-num {
            display: grid;
            place-items: center;
            width: 28px;
            height: 28px;
            border-radius: 9px;
            background: color-mix(in srgb, var(--ksd-brand) 10%, var(--ksd-bg));
            color: var(--ksd-brand);
            font-size: 11px;
            font-weight: 800;
            flex: none;
            margin-top: 1px;
        }
        .ksd-q-label {
            font-size: 13px;
            font-weight: 700;
            line-height: 1.55;
            color: var(--ksd-ink);
            overflow-wrap: anywhere;
        }
        .ksd-q-label p {
            margin: 0;
        }
        .ksd-q-help {
            margin-top: 3px;
            font-size: 11px;
            color: var(--ksd-muted);
            line-height: 1.5;
        }
        .ksd-q-type {
            flex: none;
            padding: 4px 8px;
            border-radius: 7px;
            background: var(--ksd-soft);
            border: 1px solid var(--ksd-line);
            color: var(--ksd-muted);
            font-size: 10px;
            font-weight: 700;
            white-space: nowrap;
        }
        .ksd-a-box {
            margin-left: 39px;
            padding: 11px 14px;
            border-radius: 11px;
            border: 1px solid var(--ksd-line);
            background: var(--ksd-soft);
        }
        .ksd-a-caption {
            display: block;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: var(--ksd-muted);
            margin-bottom: 5px;
        }
        .ksd-a-text {
            font-size: 13px;
            font-weight: 600;
            line-height: 1.6;
            color: var(--ksd-ink);
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }
        .ksd-a-empty {
            font-size: 12px;
            font-style: italic;
            color: var(--ksd-muted);
        }
        .ksd-choice-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 11px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 700;
            background: #e8f0fe;
            color: #1e40af;
            border: 1px solid #bfdbfe;
        }
        .ksd-choice-pill.is-positive {
            background: #dcfce7;
            color: #166534;
            border-color: #bbf7d0;
        }
        .ksd-choice-pill.is-negative {
            background: #ffe4e6;
            color: #9f1239;
            border-color: #fecdd3;
        }
        .dark .ksd-choice-pill {
            background: #1e3a8a;
            color: #dbeafe;
            border-color: #1d4ed8;
        }
        .dark .ksd-choice-pill.is-positive {
            background: #064e3b;
            color: #a7f3d0;
            border-color: #047857;
        }
        .dark .ksd-choice-pill.is-negative {
            background: #881337;
            color: #fecdd3;
            border-color: #be123c;
        }
        .ksd-chip-list {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }
        .ksd-scale-row {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .ksd-scale-score {
            display: inline-flex;
            align-items: baseline;
            gap: 3px;
            padding: 4px 10px;
            border-radius: 8px;
            background: #e8f0fe;
            color: #1d4ed8;
            font-size: 14px;
            font-weight: 800;
        }
        .dark .ksd-scale-score {
            background: #1e3a8a;
            color: #bfdbfe;
        }
        .ksd-scale-score small {
            font-size: 11px;
            font-weight: 600;
            opacity: 0.8;
        }
        .ksd-scale-track {
            flex: 1;
            min-width: 120px;
            max-width: 220px;
            height: 8px;
            border-radius: 999px;
            background: var(--ksd-line);
            overflow: hidden;
        }
        .ksd-scale-bar {
            display: block;
            height: 100%;
            border-radius: 999px;
            background: linear-gradient(90deg, var(--ksd-brand), #10b981);
        }
        .ksd-empty-state {
            padding: 36px 20px;
            border: 1px dashed var(--ksd-line);
            border-radius: 16px;
            text-align: center;
            color: var(--ksd-muted);
            font-size: 13px;
        }
        @media (max-width: 680px) {
            .ksd-meta-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .ksd-a-box {
                margin-left: 0;
            }
        }
    </style>

    {{-- HEADER RINGKASAN RESPONDEN --}}
    <section class="ksd-hero">
        <div class="ksd-hero-top">
            <div>
                <span class="ksd-eyebrow">DETAIL JAWABAN KUESIONER · {{ strtoupper($respondentTypeLabel) }}</span>
                <h2 class="ksd-name">{{ $submission->respondent_name ?: 'Responden tanpa nama' }}</h2>
                <p class="ksd-sub">{{ $formName }}{{ $sessionName ? ' · '.$sessionName : '' }}</p>
            </div>
            <div class="ksd-badges">
                <span class="ksd-badge ksd-badge-{{ $statusTone }}">✓ {{ $statusLabel }}</span>
                <span class="ksd-badge ksd-badge-blue">{{ number_format((int) ($submission->completion_percentage ?? 100), 0, ',', '.') }}% Lengkap</span>
            </div>
        </div>

        <div class="ksd-meta-grid">
            <div class="ksd-meta-item">
                <small>Nama Responden</small>
                <strong>{{ $submission->respondent_name ?: 'Tanpa nama' }}</strong>
            </div>
            <div class="ksd-meta-item">
                <small>Email</small>
                <strong>{{ $submission->respondent_email ?: '—' }}</strong>
            </div>
            <div class="ksd-meta-item">
                <small>Waktu Dikirim</small>
                <strong>{{ $submission->submitted_at?->format('d M Y, H:i') ?: '—' }}</strong>
            </div>
            <div class="ksd-meta-item">
                <small>Pertanyaan Terjawab</small>
                <strong>{{ number_format($answeredCount, 0, ',', '.') }} dari {{ number_format(max($totalQuestions, $answeredCount), 0, ',', '.') }} pertanyaan</strong>
            </div>
        </div>

        @if(count($displayMetadata) > 0)
            <div class="ksd-extra-meta">
                @foreach($displayMetadata as $metaLabel => $metaValue)
                    <span class="ksd-extra-chip">
                        <span>{{ $metaLabel }}:</span>
                        <strong>{{ $metaValue }}</strong>
                    </span>
                @endforeach
            </div>
        @endif

        @if($hasIssue || $issueNotes)
            <div class="ksd-a-box" style="margin-left: 0; border-color: #fda4af; background: color-mix(in srgb, #ffe4e6 35%, var(--ksd-bg));">
                <span class="ksd-a-caption" style="color: #be123c;">
                    Data Kendala Ujian · Status: {{ $hasIssue ? 'ADA KENDALA' : 'CATATAN' }}
                    @if($issueHandler)
                        · Ditangani oleh: {{ $issueHandler }}
                    @endif
                </span>
                <div class="ksd-a-text">{{ $issueNotes ?: 'Ada kendala tercatat.' }}</div>
            </div>
        @endif
    </section>

    {{-- DAFTAR PERTANYAAN & JAWABAN PER BAGIAN --}}
    @forelse($groupedSections as $sectionIndex => $section)
        <section class="ksd-section">
            <header class="ksd-section-head">
                <div>
                    <h3>{{ $section['title'] }}</h3>
                    @if(!empty($section['description']))
                        <p>{{ strip_tags((string) $section['description']) }}</p>
                    @endif
                </div>
                <span class="ksd-section-count">{{ count($section['items']) }} pertanyaan</span>
            </header>

            <div class="ksd-qa-list">
                @foreach($section['items'] as $item)
                    @php
                        $questionCounter++;
                        $question = $item['question'];
                        $answer = $item['answer'];
                        $qType = (string) ($question?->type ?: 'text');
                        $qTypeLabel = $typeLabels[$qType] ?? ucfirst(str_replace('_', ' ', $qType));
                        $qLabel = trim((string) ($question?->label ?: ''));
                        $qConfig = is_array($question?->config) ? $question->config : [];

                        $rawText = $answer?->value_text !== null ? trim((string) $answer->value_text) : null;
                        $rawNumber = $answer?->value_number !== null ? (float) $answer->value_number : null;
                        $rawBool = $answer?->value_boolean;
                        $rawDate = $answer?->value_date;
                        $rawDateTime = $answer?->value_datetime;
                        $rawJson = is_array($answer?->value_json) ? $answer->value_json : null;

                        $hasAnswer = ($rawText !== null && $rawText !== '')
                            || $rawNumber !== null
                            || $rawBool !== null
                            || $rawDate !== null
                            || $rawDateTime !== null
                            || (! empty($rawJson));
                    @endphp

                    <article class="ksd-qa-card">
                        <div class="ksd-q-header">
                            <div class="ksd-q-title-wrap">
                                <span class="ksd-q-num">{{ str_pad((string) $questionCounter, 2, '0', STR_PAD_LEFT) }}</span>
                                <div>
                                    <div class="ksd-q-label">
                                        @if($qLabel !== '')
                                            {!! \App\Services\SurveyFormBuilder::cleanRichText($qLabel) !!}
                                        @else
                                            Pertanyaan #{{ $questionCounter }}
                                        @endif
                                    </div>
                                    @if(!empty($question?->help_text))
                                        <div class="ksd-q-help">{{ strip_tags((string) $question->help_text) }}</div>
                                    @endif
                                </div>
                            </div>
                            <span class="ksd-q-type">{{ $qTypeLabel }}</span>
                        </div>

                        <div class="ksd-a-box">
                            <span class="ksd-a-caption">Jawaban Responden</span>

                            @if(! $hasAnswer)
                                <div class="ksd-a-empty">Tidak diisi / Kosong</div>
                            @elseif(in_array($qType, ['linear_scale', 'rating'], true) && $rawNumber !== null)
                                @php
                                    $maxScale = (float) ($qType === 'rating' ? ($qConfig['rating_max'] ?? 5) : ($qConfig['scale_max'] ?? 5));
                                    $pct = min(100, max(0, ($rawNumber / max(1, $maxScale)) * 100));
                                    $formattedNum = floor($rawNumber) == $rawNumber
                                        ? number_format($rawNumber, 0, ',', '.')
                                        : number_format($rawNumber, 2, ',', '.');
                                @endphp
                                <div class="ksd-scale-row">
                                    <span class="ksd-scale-score">{{ $formattedNum }} <small>/ {{ (int) $maxScale }}</small></span>
                                    <div class="ksd-scale-track"><span class="ksd-scale-bar" style="width: {{ $pct }}%"></span></div>
                                </div>
                            @elseif($qType === 'number' && $rawNumber !== null)
                                <div class="ksd-a-text">
                                    {{ floor($rawNumber) == $rawNumber ? number_format($rawNumber, 0, ',', '.') : number_format($rawNumber, 2, ',', '.') }}
                                </div>
                            @elseif(in_array($qType, ['checkbox', 'checkbox_grid'], true) && !empty($rawJson))
                                <div class="ksd-chip-list">
                                    @foreach($rawJson as $chip)
                                        <span class="ksd-choice-pill">✓ {{ is_scalar($chip) ? $chip : json_encode($chip, JSON_UNESCAPED_UNICODE) }}</span>
                                    @endforeach
                                </div>
                            @elseif(in_array($qType, ['radio', 'select'], true))
                                @php
                                    $choiceText = $rawText ?? ($rawBool !== null ? ($rawBool ? 'Ya' : 'Tidak') : (string) ($rawNumber ?? ''));
                                    $normChoice = strtolower(trim($choiceText));
                                    $pillClass = match (true) {
                                        in_array($normChoice, ['ya', 'iya', 'yes', 'sangat baik', 'baik', 'sesuai', 'sangat puas', 'puas', 'sudah'], true) => 'is-positive',
                                        in_array($normChoice, ['tidak', 'no', 'kurang', 'sangat kurang', 'tidak sesuai', 'tidak puas', 'belum'], true) => 'is-negative',
                                        default => '',
                                    };
                                @endphp
                                <span class="ksd-choice-pill {{ $pillClass }}">● {{ $choiceText }}</span>
                                @if($answer->note())
                                    <div class="ksd-a-text" style="margin-top:8px"><b>Catatan:</b> {{ $answer->note() }}</div>
                                @endif
                            @elseif($rawDate !== null)
                                <div class="ksd-a-text">{{ $rawDate->format('d M Y') }}</div>
                            @elseif($rawDateTime !== null)
                                <div class="ksd-a-text">{{ $rawDateTime->format('d M Y, H:i') }}</div>
                            @elseif($rawBool !== null)
                                <span class="ksd-choice-pill {{ $rawBool ? 'is-positive' : 'is-negative' }}">● {{ $rawBool ? 'Ya' : 'Tidak' }}</span>
                            @else
                                <div class="ksd-a-text">{{ $rawText ?? ($rawNumber !== null ? (string) $rawNumber : (is_array($rawJson) ? implode(', ', $rawJson) : '—')) }}</div>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @empty
        <div class="ksd-empty-state">
            Belum ada jawaban yang tersimpan untuk pengisian ini.
        </div>
    @endforelse
</div>
