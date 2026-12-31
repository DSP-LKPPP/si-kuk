@props(['surveys', 'questionCounts', 'availableCount', 'endingSoonCount', 'activeProgramCount', 'exams', 'selectableQuestionnaires'])

@php
    $now = now();
    $completedCount = max(0, $activeProgramCount - $availableCount);
    $isSoon = fn ($program): bool => $program->questionnaire_closes_at !== null && $program->questionnaire_closes_at->lte($now->copy()->addDays(3));
    $isCritical = fn ($program): bool => $program->questionnaire_closes_at !== null && $program->questionnaire_closes_at->lte($now->copy()->addDay());
    $onPage = $surveys->getCollection();
    $filters = collect([
        ['key' => 'soon', 'label' => 'Segera berakhir', 'count' => $onPage->filter($isSoon)->count()],
        ...collect(App\Enums\Assessment\TukType::options())->map(fn (string $label, string $mode): array => ['key' => $mode, 'label' => $label, 'count' => $onPage->where('delivery_mode', $mode)->count()])->values()->all(),
    ])->filter(fn (array $filter): bool => $filter['count'] > 0 && $filter['count'] < $onPage->count());
    /* Bagian masa pengisian yang sudah lewat, dalam persen. */
    $elapsed = function ($program) use ($now): ?int {
        if ($program->starts_at === null || $program->questionnaire_closes_at === null || $program->questionnaire_closes_at->lte($program->starts_at)) {
            return null;
        }

        return (int) round(min(1, $program->starts_at->diffInSeconds($now) / $program->starts_at->diffInSeconds($program->questionnaire_closes_at)) * 100);
    };
@endphp

<x-portal.hero
    eyebrow="Survei & kuesioner"
    title="Pilih kegiatan,"
    accent="lalu beri masukan."
    lead="Hanya kuesioner untuk peran Anda yang tampil di sini, dimulai dari tenggat terdekat."
    :metrics="$activeProgramCount > 0 ? [
        ['value' => $availableCount, 'label' => 'Perlu diisi'],
        ['value' => $endingSoonCount, 'label' => 'Ditutup dalam 3 hari'],
        ['value' => $completedCount, 'label' => 'Sudah diisi'],
    ] : []"
/>

@if($surveys->isEmpty() && $exams->contains('state', App\Services\ParticipantExamService::LOCKED))
    <x-portal.empty icon="form" title="Kuesioner susulan menunggu Anda">
        <p>Hasil ujian Anda sudah keluar dan terbuka setelah kuesionernya dikirim.</p>
        <a class="landing-btn landing-btn-primary" href="{{ route('home', ['tab' => 'ujian']) }}">Pilih ujian <span aria-hidden="true">→</span></a>
    </x-portal.empty>
@elseif($surveys->isEmpty() && $completedCount === 0 && $selectableQuestionnaires === [])
    <x-portal.empty icon="check" title="Kuesioner Anda sudah terkirim">
        <p>Terima kasih. Kuesioner hanya bisa diisi satu kali, dan sekarang tinggal menunggu data ujian Anda terhubung dengan PPSDM.</p>
    </x-portal.empty>
@elseif($surveys->isEmpty() && $completedCount === 0)
    <x-portal.exam-picker :questionnaires="$selectableQuestionnaires" />
@elseif($surveys->isEmpty())
    <x-portal.empty icon="form" title="Semua kuesioner sudah Anda isi">
        <p>Terima kasih atas masukan Anda. Kuesioner baru tampil di sini begitu kegiatannya dibuka.</p>
        <a class="landing-btn landing-btn-light" href="{{ route('home', ['tab' => 'riwayat']) }}">Lihat riwayat <span aria-hidden="true">→</span></a>
    </x-portal.empty>
@else
    <section aria-label="Daftar kuesioner" data-list>
        <x-portal.list-tools :filters="$filters" label="Saring kuesioner" :searchable="$onPage->count() > 5" />

        <ul class="survey-list">
            @foreach($onPage as $program)
                @php($progress = $elapsed($program))
                <li class="survey-item {{ $isCritical($program) ? 'is-critical' : ($isSoon($program) ? 'is-soon' : '') }}" data-reveal data-deadline-scope data-list-row data-tags="{{ $program->delivery_mode }}{{ $isSoon($program) ? ' soon' : '' }}" data-name="{{ mb_strtolower($program->name) }}" data-spotlight>
                    <div class="survey-item-head">
                        <span class="portal-chip">{{ $program->examSchemeLabel() ?: 'Kegiatan' }}</span>
                        @if($program->questionnaire_closes_at)
                            <b class="portal-time" data-deadline="{{ $program->questionnaire_closes_at->toIso8601String() }}" data-deadline-format="text" data-deadline-prefix="Sisa ">Sisa {{ $program->questionnaire_closes_at->diffForHumans($now, ['parts' => 2, 'syntax' => Carbon\CarbonInterface::DIFF_ABSOLUTE]) }}</b>
                        @else
                            <b class="portal-time">Tanpa tenggat</b>
                        @endif
                    </div>
                    <h2>{{ $program->name }}</h2>
                    <p>{{ $program->description ?: 'Masukan Anda membantu memperbaiki pelaksanaan kegiatan berikutnya.' }}</p>
                    <ul class="survey-item-facts">
                        <li><x-portal.icon name="monitor" size="16" />{{ $program->tukLabel() }}</li>
                        @if($program->displayLocation())<li><x-portal.icon name="pin" size="16" />{{ $program->displayLocation() }}</li>@endif
                        @isset($questionCounts[$program->id])<li><x-portal.icon name="form" size="16" />{{ $questionCounts[$program->id] }} pertanyaan</li>@endisset
                    </ul>
                    <div class="survey-item-foot">
                        <div class="survey-window">
                            @if($progress !== null)<span class="survey-window-bar" aria-hidden="true"><i style="--elapsed:{{ $progress }}%"></i></span>@endif
                            <small>{{ $program->questionnaire_closes_at ? 'Ditutup '.$program->questionnaire_closes_at->translatedFormat('l, d M Y, H.i') : 'Dapat diisi selama kegiatan dibuka' }}</small>
                        </div>
                        <a class="landing-btn landing-btn-primary" href="{{ route('portal.program.open', $program) }}" aria-label="Isi kuesioner {{ $program->name }}" data-deadline-link>Isi kuesioner <span aria-hidden="true">→</span></a>
                    </div>
                </li>
            @endforeach
        </ul>
        <x-portal.no-match>Tidak ada kuesioner yang cocok{{ $surveys->hasPages() ? ' di halaman ini' : '' }}.</x-portal.no-match>
        {{ $surveys->links('components.portal.pagination') }}
    </section>
@endif
