@props(['exams'])

@php
    /* Hasil yang masih terkunci memang tidak dikirim ke halaman ini; lihat ParticipantExamService. */
    use App\Services\ParticipantExamService as Exam;

    $locked = $exams->where('state', Exam::LOCKED)->count();
    $chips = [
        Exam::CANCELLED => ['Dibatalkan', 'is-muted'],
        Exam::UPCOMING => ['Akan datang', ''],
        Exam::WAITING => ['Menunggu hasil', 'is-waiting-result'],
        Exam::LOCKED => ['Hasil sudah keluar', 'is-ready'],
    ];
@endphp

<x-portal.hero
    eyebrow="Informasi ujian"
    title="Ujian Anda,"
    accent="jadwal dan hasilnya."
    :lead="$locked > 0 ? 'Hasil ujian terbuka begitu kuesionernya Anda kirim.' : 'Seluruh ujian yang mendaftarkan Anda sebagai peserta.'"
/>

@if($exams->isEmpty())
    <x-portal.empty icon="calendar" title="Belum ada data ujian">
        <p>Ujian tampil di sini setelah akun Anda terdaftar sebagai pesertanya.</p>
        <a class="landing-btn landing-btn-light" href="{{ route('home', ['tab' => 'bantuan']) }}">Seharusnya ada? Laporkan <span aria-hidden="true">→</span></a>
    </x-portal.empty>
@else
    <ul class="exam-list">
        @foreach($exams as $exam)
            @php($session = $exam['session'])
            @php($result = $exam['result'])
            <li class="exam-item" data-reveal>
                <div class="exam-item-head">
                    <span class="portal-chip">{{ $session->examSchemeLabel() ?: 'Ujian' }}</span>
                    @if($result)
                        <b class="exam-chip {{ $result['missed'] ? 'is-muted' : ($result['passed'] ? 'is-ready' : 'is-failed') }}">{{ $result['missed'] ? 'Tidak ikut ujian' : $result['label'] }}</b>
                    @else
                        <b class="exam-chip {{ $chips[$exam['state']][1] }}">{{ $chips[$exam['state']][0] }}</b>
                    @endif
                </div>
                <h2>{{ $session->name }}</h2>

                <dl class="exam-facts">
                    <div><dt>Waktu ujian</dt><dd>{{ $exam['starts_at'] ? $exam['starts_at']->translatedFormat('l, d M Y, H.i').($exam['ends_at']?->isSameDay($exam['starts_at']) ? '–'.$exam['ends_at']->format('H.i') : '') : 'Belum tercatat' }}</dd></div>
                    @if($exam['slot_name'])<div><dt>Sesi</dt><dd>{{ $exam['slot_name'] }}</dd></div>@endif
                    <div><dt>Tempat</dt><dd>{{ $session->displayLocation() ?: 'Belum tercatat' }}</dd></div>
                    <div><dt>Jenis TUK</dt><dd>{{ $session->tukLabel() }}</dd></div>
                    @if($exam['exam_number'])<div><dt>Nomor ujian</dt><dd>{{ $exam['exam_number'] }}</dd></div>@endif
                    <div>
                        <dt>Kuesioner</dt>
                        <dd>
                            @if($exam['submission'])
                                Sudah diisi {{ $exam['submission']->submitted_at?->translatedFormat('d M Y, H.i') }}
                            @elseif($exam['can_fill'])
                                Belum diisi{{ $exam['is_late'] ? ', masih bisa diisi susulan' : ($session->questionnaire_closes_at ? ', ditutup '.$session->questionnaire_closes_at->translatedFormat('d M Y, H.i') : '') }}
                            @elseif($exam['state'] === Exam::UPCOMING)
                                Dibuka saat ujian dimulai
                            @elseif($session->status === 'closed' || $session->questionnaire_closes_at?->isPast())
                                Tidak diisi, sudah ditutup
                            @else
                                Tidak dibuka
                            @endif
                        </dd>
                    </div>
                </dl>

                @if($result && ! $result['missed'])
                    <dl class="exam-result">
                        <div><dt>Skor</dt><dd>{{ $result['score'] !== null ? rtrim(rtrim(number_format($result['score'], 2, ',', '.'), '0'), ',') : 'Tanpa skor' }}</dd></div>
                        <div><dt>Hasil</dt><dd>{{ $result['label'] }}</dd></div>
                        @if($result['certificate_number'])<div><dt>Nomor sertifikat</dt><dd>{{ $result['certificate_number'] }}</dd></div>@endif
                    </dl>
                @elseif($exam['state'] === Exam::LOCKED)
                    <div class="exam-locked">
                        <p><strong>Isi kuesioner untuk melihat skor dan hasil Anda.</strong> Jawaban tidak memengaruhi hasil ujian.</p>
                        <a class="landing-btn landing-btn-primary" href="{{ route('portal.program.open', ['assessmentSession' => $session, 'role' => 'peserta']) }}" aria-label="Isi kuesioner {{ $session->name }}">Isi kuesioner <span aria-hidden="true">→</span></a>
                    </div>
                @elseif($exam['state'] === Exam::WAITING)
                    <div class="exam-locked">
                        <p>Hasil ujian belum diumumkan.</p>
                        @if($exam['can_fill'])<a class="landing-btn landing-btn-primary" href="{{ route('portal.program.open', ['assessmentSession' => $session, 'role' => 'peserta']) }}" aria-label="Isi kuesioner {{ $session->name }}">Isi kuesioner <span aria-hidden="true">→</span></a>@endif
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
@endif
