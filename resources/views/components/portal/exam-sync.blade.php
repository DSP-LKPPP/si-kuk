@props(['requests', 'isUnreachable'])

@php
    use App\Enums\Assessment\ExamScheme;
    use App\Enums\Assessment\ExamSyncStatus;
    use App\Enums\Assessment\TukType;
    use App\Http\Controllers\ExamSyncRequestController;
    use App\Support\RespondentType;

    $user = auth()->user();
    $bag = $errors->getBag('examSync');
    $isIdentityLocked = $user->isManagedByMetabase() && filled($user->identity_number);
    $isAwaitingExam = $requests->contains(fn ($examRequest): bool => $examRequest->isAwaitingExam());
    /* Pengajuan yang kuesionernya belum diisi masih bisa diperbaiki lewat formulir yang sama. */
    $draft = $requests->first(fn ($examRequest): bool => $examRequest->status->isOpen());
    $chosen = [
        'respondent_type' => request()->query('peran', $draft?->respondent_type),
        'exam_scheme' => request()->query('skema', $draft?->exam_scheme->value),
        'delivery_mode' => $draft?->delivery_mode,
    ];
    $selects = [
        'respondent_type' => ['label' => 'Anda sebagai', 'options' => array_intersect_key(RespondentType::LABELS, array_flip(RespondentType::LEVEL_ONE))],
        'exam_scheme' => ['label' => 'Skema ujian', 'options' => ExamScheme::options()],
        'delivery_mode' => ['label' => 'Jenis tempat ujian (TUK)', 'options' => TukType::options()],
    ];
@endphp

<x-portal.hero
    eyebrow="Ujian belum muncul"
    title="Tetap bisa mengisi,"
    accent="datanya menyusul."
    lead="Pakai halaman ini bila ujian Anda belum ada di menu Survei. Isi data ujiannya, jawab kuesionernya, lalu sistem menghubungkannya ke data PPSDM."
/>

@if($isUnreachable)
    <x-portal.flash tone="error">Untuk saat ini data ujian belum bisa diambil otomatis karena layanan data PPSDM sedang tidak dapat diakses. Anda tetap bisa mengisi kuesioner di bawah.</x-portal.flash>
@endif

@if($requests->isNotEmpty())
    <section class="exam-sync-list" aria-labelledby="examSyncListTitle">
        <h2 id="examSyncListTitle" class="exam-sync-title">Pengajuan Anda</h2>
        <ul class="survey-list">
            @foreach($requests as $examRequest)
                @php($retryAt = $examRequest->userRetryAt())
                <li class="survey-item">
                    <div class="survey-item-head">
                        <span class="portal-chip">{{ $examRequest->status->getLabel() }}</span>
                        <b class="portal-time">{{ $examRequest->exam_date->translatedFormat('d M Y') }}</b>
                    </div>
                    <h2>{{ $examRequest->organizer_name }}</h2>
                    <p class="exam-sync-message">{{ $examRequest->statusMessage() }}</p>
                    <ul class="survey-item-facts">
                        <li><x-portal.icon name="shield" size="16" />{{ RespondentType::label($examRequest->respondent_type) }}</li>
                        <li><x-portal.icon name="form" size="16" />{{ $examRequest->exam_scheme->getLabel() }}</li>
                        <li><x-portal.icon :name="$examRequest->survey_submission_id !== null ? 'check' : 'alert'" size="16" />{{ $examRequest->survey_submission_id !== null ? 'Kuesioner sudah diisi' : 'Kuesioner belum diisi' }}</li>
                    </ul>
                    @if($examRequest->status->isOpen())
                        <div class="survey-item-foot">
                            <div class="survey-window">
                                @if($examRequest->last_attempted_at)<small>Terakhir diperiksa {{ $examRequest->last_attempted_at->diffForHumans() }}</small>@endif
                                @if($examRequest->status === ExamSyncStatus::Pending && $retryAt)<small>· Bisa Anda coba lagi {{ $retryAt->translatedFormat('d M, H.i') }}</small>@endif
                            </div>
                            <div class="exam-sync-actions">
                                @if($examRequest->status === ExamSyncStatus::Pending && ! $retryAt)
                                    <form method="post" action="{{ route('portal.exam-sync.sync', $examRequest) }}" data-exam-sync-form>
                                        @csrf
                                        <button type="submit" class="landing-btn landing-btn-light" data-busy-label="Mencari data…">Coba sync</button>
                                    </form>
                                @endif
                                @if($examRequest->survey_submission_id === null)
                                    <a class="landing-btn landing-btn-primary" href="{{ route('portal.exam-sync.open', $examRequest) }}">Isi kuesioner <span aria-hidden="true">→</span></a>
                                @endif
                            </div>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>
@endif

@if($isAwaitingExam)
    <p class="home-muted">Kuesioner hanya bisa diisi satu kali. Formulir ini terbuka lagi setelah pengajuan Anda selesai diproses.</p>
@else
<section class="portal-panel" aria-labelledby="examSyncFormTitle">
    <h2 id="examSyncFormTitle">Data ujian Anda</h2>
    <p class="home-muted">Data dicocokkan lewat email akun ini, <strong>{{ $user->email }}</strong>. Pastikan sama dengan email Anda di PPSDM. Kuesioner hanya bisa diisi satu kali, jadi periksa dulu datanya.</p>
    <form method="post" action="{{ route('portal.exam-sync.store') }}" class="exam-sync-form" data-exam-sync-form>
        @csrf
        @foreach($selects as $name => $select)
            <div class="portal-field">
                <label for="examSync-{{ $name }}">{{ $select['label'] }}</label>
                <select class="support-input" id="examSync-{{ $name }}" name="{{ $name }}" required @if($bag->has($name)) aria-invalid="true" aria-describedby="examSync-{{ $name }}-error" @endif>
                    <option value="">Pilih</option>
                    @foreach($select['options'] as $value => $label)<option value="{{ $value }}" @selected(old($name, $chosen[$name] ?? null) === (string) $value)>{{ $label }}</option>@endforeach
                </select>
                @if($bag->has($name))<p class="support-error" id="examSync-{{ $name }}-error" role="alert">{{ $bag->first($name) }}</p>@endif
            </div>
        @endforeach
        <x-portal.field bag="examSync" name="exam_date" label="Tanggal ujian" type="date" required :value="($draft?->exam_date ?? today())->toDateString()" min="{{ today()->subDays(ExamSyncRequestController::MAX_EXAM_AGE_DAYS)->toDateString() }}" max="{{ today()->toDateString() }}" />
        <x-portal.field bag="examSync" name="organizer_name" label="Penyelenggara ujian" required maxlength="191" :value="$draft?->organizer_name" placeholder="Contoh: BKPSDM Kota Bandung" />
        <x-portal.field bag="examSync" name="identity_number" label="NIK atau NIP" required inputmode="numeric" maxlength="50" :value="$user->identity_number ?: $draft?->identity_number" :readonly="$isIdentityLocked" :hint="$isIdentityLocked ? 'Terkunci, mengikuti data PPSDM.' : 'Dipakai pengelola untuk mencocokkan data bila email Anda berbeda.'" />
        <div class="exam-sync-submit">
            <button type="submit" class="landing-btn landing-btn-primary" data-busy-label="Memeriksa…">Lanjut isi kuesioner <span aria-hidden="true">→</span></button>
        </div>
    </form>
</section>
@endif

<script>
    // Mencari data bisa berlangsung puluhan detik, jadi tombolnya dikunci agar tidak ditekan dua kali.
    document.querySelectorAll('[data-exam-sync-form]').forEach((form) => form.addEventListener('submit', () => {
        const button = form.querySelector('button[type=submit]');
        button.disabled = true;
        button.textContent = button.dataset.busyLabel;
    }));
    addEventListener('pageshow', (event) => { if (event.persisted) location.reload(); });
</script>
