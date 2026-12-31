@props(['surveys', 'recentSubmissions', 'greeting', 'firstName', 'availableCount', 'activeProgramCount', 'historyCount', 'endingSoonCount', 'questionCounts', 'exams', 'openExamSyncCount' => 0])

@php
    /*
     * Beranda portal. $surveys sudah diurutkan dari tenggat terdekat oleh PortalHomeController.
     * Hitung mundur dijalankan portal-deadline.js dan penyaring oleh portal-list.js; tanpa JavaScript semua isi tetap terbaca.
     */
    $now = now();
    $focus = $surveys->first();
    /* Kuesioner susulan tidak ada di $surveys, jadi tanpa ini Beranda menyatakan semuanya sudah selesai. */
    $lateExam = $focus ? null : $exams->firstWhere('state', App\Services\ParticipantExamService::LOCKED);
    $completedCount = max(0, $activeProgramCount - $availableCount);
    $progress = $activeProgramCount > 0 ? (int) round($completedCount / $activeProgramCount * 100) : 0;
    $urgency = fn ($program): string => match (true) {
        $program->questionnaire_closes_at === null => 'none',
        $program->questionnaire_closes_at->lte($now->copy()->addDay()) => 'critical',
        $program->questionnaire_closes_at->lte($now->copy()->addDays(3)) => 'soon',
        default => 'normal',
    };
    $modeLabel = fn ($program): string => $program->tukLabel();
    $remaining = function ($program) use ($now): array {
        $seconds = max(0, (int) $now->diffInSeconds($program->questionnaire_closes_at));

        return ['Hari' => intdiv($seconds, 86400), 'Jam' => intdiv($seconds % 86400, 3600), 'Menit' => intdiv($seconds % 3600, 60), 'Detik' => $seconds % 60];
    };
    $filters = collect([
        ['key' => 'soon', 'label' => 'Segera berakhir', 'count' => $surveys->filter(fn ($program): bool => in_array($urgency($program), ['critical', 'soon'], true))->count()],
        ...collect(App\Enums\Assessment\TukType::options())->map(fn (string $label, string $mode): array => ['key' => $mode, 'label' => $label, 'count' => $surveys->where('delivery_mode', $mode)->count()])->values()->all(),
    ])->filter(fn (array $filter): bool => $filter['count'] > 0 && $filter['count'] < $surveys->count());
    $accent = match (true) {
        $availableCount > 0 => "{$availableCount} kuesioner menunggu Anda.",
        $lateExam !== null => 'Hasil ujian Anda sudah keluar.',
        $completedCount > 0 => 'Semua sudah beres.',
        default => 'Selamat datang di portal.',
    };
    $lead = match (true) {
        $endingSoonCount > 0 && $endingSoonCount === $availableCount => 'Ditutup dalam 3 hari ke depan. Sempatkan mengisi sebelum tenggatnya.',
        $endingSoonCount > 0 => "{$endingSoonCount} di antaranya ditutup dalam 3 hari ke depan. Mulai dari yang paling dekat.",
        $availableCount > 0 => 'Tidak ada tenggat mendesak. Isi saat pengalaman Anda masih segar.',
        default => null,
    };
    $deadlinesByDay = $surveys->whereNotNull('questionnaire_closes_at')->countBy(fn ($program): string => $program->questionnaire_closes_at->toDateString());
@endphp

<x-portal.hero
    :eyebrow="$now->translatedFormat('l, d F Y')"
    :title="$greeting.', '.$firstName.'.'"
    :accent="$accent"
    :lead="$lead"
/>

<div class="home-top">
    @if($focus)
        <section class="home-focus" aria-labelledby="homeFocusTitle" data-deadline-scope data-spotlight>
            <span class="home-focus-art" aria-hidden="true"><i></i><i></i><i></i></span>
            <div class="home-focus-copy">
                <span class="home-focus-label">{{ $availableCount > 1 && $focus->questionnaire_closes_at ? 'Tenggat terdekat' : 'Siap diisi' }}</span>
                <h2 id="homeFocusTitle">{{ $focus->name }}</h2>
                <p>{{ $focus->description ?: 'Masukan Anda membantu memperbaiki pelaksanaan kegiatan berikutnya.' }}</p>
                <ul class="home-tags">
                    <li>{{ $focus->examSchemeLabel() ?: 'Kegiatan' }}</li>
                    <li>{{ $modeLabel($focus) }}</li>
                    @if($focus->displayLocation())<li>{{ $focus->displayLocation() }}</li>@endif
                    @isset($questionCounts[$focus->id])<li>{{ $questionCounts[$focus->id] }} pertanyaan</li>@endisset
                </ul>
            </div>
            <div class="home-focus-action">
                @if($focus->questionnaire_closes_at)
                    <div class="home-countdown" role="timer" aria-label="Sisa waktu pengisian" data-deadline="{{ $focus->questionnaire_closes_at->toIso8601String() }}" data-deadline-format="blocks">
                        @foreach($remaining($focus) as $unit => $value)
                            <span><b data-unit="{{ $unit }}">{{ str_pad((string) $value, 2, '0', STR_PAD_LEFT) }}</b><small>{{ $unit }}</small></span>
                        @endforeach
                    </div>
                    <small class="home-deadline-date">Ditutup {{ $focus->questionnaire_closes_at->translatedFormat('l, d M Y, H.i') }}</small>
                @else
                    <small class="home-deadline-date">Tidak ada batas waktu pengisian</small>
                @endif
                <a class="home-start" href="{{ route('portal.program.open', $focus) }}" data-deadline-link>Isi sekarang <span aria-hidden="true">→</span></a>
            </div>
        </section>
    @elseif($lateExam)
        <section class="home-focus" aria-labelledby="homeFocusTitle" data-spotlight>
            <span class="home-focus-art" aria-hidden="true"><i></i><i></i><i></i></span>
            <div class="home-focus-copy">
                <span class="home-focus-label">Hasil ujian terkunci</span>
                <h2 id="homeFocusTitle">Isi kuesioner untuk melihat hasil ujian Anda.</h2>
                <p>{{ $lateExam['session']->name }}</p>
                <ul class="home-tags">
                    <li>{{ $lateExam['session']->examSchemeLabel() ?: 'Ujian' }}</li>
                    @if($lateExam['starts_at'])<li>{{ $lateExam['starts_at']->translatedFormat('d M Y') }}</li>@endif
                </ul>
            </div>
            <div class="home-focus-action">
                <small class="home-deadline-date">Masih bisa diisi susulan</small>
                <a class="home-start" href="{{ route('portal.program.open', ['assessmentSession' => $lateExam['session'], 'role' => 'peserta']) }}">Isi sekarang <span aria-hidden="true">→</span></a>
            </div>
        </section>
    @else
        <section class="home-focus is-clear" aria-labelledby="homeFocusTitle" data-spotlight>
            <span class="home-focus-art" aria-hidden="true"><i></i><i></i><i></i></span>
            <div class="home-focus-copy">
                <span class="home-focus-label">{{ $completedCount > 0 ? 'Semua selesai' : 'Belum ada penugasan' }}</span>
                <h2 id="homeFocusTitle">{{ $completedCount > 0 ? 'Terima kasih, semua kuesioner sudah Anda isi.' : 'Belum ada kuesioner untuk Anda.' }}</h2>
                <p>{{ $completedCount > 0 ? 'Kuesioner baru akan tampil di sini begitu kegiatannya dibuka.' : 'Kuesioner tampil di sini setelah kegiatan dibuka dan akun Anda terdaftar sebagai pesertanya.' }}</p>
            </div>
            @if($completedCount === 0 && $openExamSyncCount === 0)<div class="home-focus-action"><a class="home-start" href="{{ route('home', ['tab' => 'survei']) }}">Ujian belum muncul? Pilih kuesioner <span aria-hidden="true">→</span></a></div>@endif
        </section>
    @endif

    <section class="portal-panel home-progress" aria-label="Progres pengisian">
        <div class="home-ring" role="img" aria-label="{{ $progress }} persen selesai" style="--progress:{{ $progress }}">
            <svg viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="51" pathLength="100"/><circle class="home-ring-value" cx="60" cy="60" r="51" pathLength="100"/></svg>
            <strong><span data-count="{{ $progress }}">{{ $progress }}</span>%</strong>
        </div>
        <div>
            <h2>Progres Anda</h2>
            <p>{{ $activeProgramCount > 0 ? "{$completedCount} dari {$activeProgramCount} kegiatan aktif sudah diisi." : 'Belum ada kegiatan aktif.' }}</p>
            <a class="text-link" href="{{ route('home', ['tab' => 'riwayat']) }}">{{ $historyCount }} kuesioner terkirim <span aria-hidden="true">→</span></a>
        </div>
    </section>
</div>

<div class="home-bottom{{ $surveys->count() > 1 ? '' : ' is-single' }}">
    @if($surveys->count() > 1)
        <section class="portal-panel" aria-labelledby="homeListTitle" data-list data-reveal>
            <div class="home-card-head">
                <div><h2 id="homeListTitle">Perlu diisi</h2><p>Diurutkan dari tenggat terdekat.</p></div>
                <a class="text-link" href="{{ route('home', ['tab' => 'survei']) }}">Lihat semua ({{ $availableCount }}) <span aria-hidden="true">→</span></a>
            </div>

            <div class="home-week" data-list-tools hidden role="group" aria-label="Saring menurut hari tenggat">
                @foreach(range(0, 6) as $offset)
                    @php($day = $now->copy()->addDays($offset))
                    @php($count = $deadlinesByDay->get($day->toDateString(), 0))
                    <button type="button" data-day="{{ $day->toDateString() }}" aria-pressed="false" aria-label="{{ $day->translatedFormat('l, d F') }}, {{ $count }} tenggat" @disabled($count === 0)>
                        <small>{{ $offset === 0 ? 'Hari ini' : $day->translatedFormat('D') }}</small><b>{{ $day->format('j') }}</b><i aria-hidden="true">{{ $count ?: '' }}</i>
                    </button>
                @endforeach
            </div>
            <x-portal.list-tools :filters="$filters" label="Saring kuesioner" :searchable="$surveys->count() > 5" />

            <ul class="home-list">
                @foreach($surveys as $program)
                    <li class="home-row is-{{ $urgency($program) }}" data-deadline-scope data-list-row data-tags="{{ $program->delivery_mode }}{{ in_array($urgency($program), ['critical', 'soon'], true) ? ' soon' : '' }}" data-day="{{ $program->questionnaire_closes_at?->toDateString() }}" data-name="{{ mb_strtolower($program->name) }}">
                        <a href="{{ route('portal.program.open', $program) }}" data-deadline-link>
                            <span class="home-row-copy"><strong>{{ $program->name }}</strong><small>{{ $program->examSchemeLabel() ?: 'Kegiatan' }} · {{ $modeLabel($program) }}@if($program->displayLocation()) · {{ $program->displayLocation() }}@endif</small></span>
                            <span class="home-row-time">
                                @if($program->questionnaire_closes_at)
                                    <b data-deadline="{{ $program->questionnaire_closes_at->toIso8601String() }}" data-deadline-format="text">{{ $program->questionnaire_closes_at->diffForHumans($now, ['parts' => 2, 'syntax' => Carbon\CarbonInterface::DIFF_ABSOLUTE]) }}</b>
                                    <small>{{ $program->questionnaire_closes_at->translatedFormat('d M, H.i') }}</small>
                                @else
                                    <b>Tanpa tenggat</b>
                                @endif
                            </span>
                            <span class="home-row-arrow" aria-hidden="true">→</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <x-portal.no-match>Tidak ada kuesioner yang cocok.</x-portal.no-match>
        </section>
    @endif

    <div class="home-side">
        <section class="portal-panel" aria-labelledby="homeRecentTitle" data-reveal>
            <div class="home-card-head"><div><h2 id="homeRecentTitle">Terakhir dikirim</h2></div>@if($recentSubmissions->isNotEmpty())<a class="text-link" href="{{ route('home', ['tab' => 'riwayat']) }}">Riwayat <span aria-hidden="true">→</span></a>@endif</div>
            @if($recentSubmissions->isEmpty())
                <p class="home-muted">Kuesioner yang sudah Anda kirim akan tercatat di sini.</p>
            @else
                <ol class="home-recent">
                    @foreach($recentSubmissions as $submission)
                        <li><strong>{{ $submission->assessmentSession?->name ?: $submission->formVersion?->form?->name ?: 'Kuesioner' }}</strong><small>{{ $submission->submitted_at?->translatedFormat('d M Y, H.i') ?: 'Tanggal tidak tercatat' }}</small></li>
                    @endforeach
                </ol>
            @endif
        </section>
        @if($openExamSyncCount > 0)<x-portal.exam-sync-nudge :open-count="$openExamSyncCount" />@endif
        @if($exams->isNotEmpty())
            @php($lockedExams = $exams->where('state', App\Services\ParticipantExamService::LOCKED)->count())
            <a class="portal-nudge" href="{{ route('home', ['tab' => 'ujian']) }}" data-spotlight data-reveal>
                <strong>{{ $lockedExams > 0 ? 'Hasil ujian Anda sudah keluar' : 'Informasi ujian Anda' }}</strong>
                <span>{{ $lockedExams > 0 ? 'Isi kuesionernya, lalu lihat hasilnya' : 'Lihat jadwal, skor, dan hasil' }} <i aria-hidden="true">→</i></span>
            </a>
        @endif
        @if(blank(auth()->user()->identity_number) || blank(auth()->user()->institution))
            <a class="portal-nudge" href="{{ route('home', ['tab' => 'profil']) }}" data-spotlight data-reveal><strong>Lengkapi NIK/NIP dan instansi</strong><span>Sekali isi, otomatis di setiap kuesioner <i aria-hidden="true">→</i></span></a>
        @endif
        @if($surveys->isNotEmpty())<x-portal.guidance />@endif
    </div>
</div>
