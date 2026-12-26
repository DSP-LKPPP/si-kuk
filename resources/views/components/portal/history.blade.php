@props(['history', 'monthlyActivity', 'availableCount'])

@php
    use App\Support\RespondentType;

    $now = now();
    $years = $history->countBy(fn ($submission): string => $submission->submitted_at?->format('Y') ?? '');
    $filters = $years->filter(fn (int $count, string|int $year): bool => $year !== '')
        ->map(fn (int $count, string|int $year): array => ['key' => (string) $year, 'label' => (string) $year, 'count' => $count])
        ->when($years->count() < 2, fn ($items) => $items->take(0));
    $latest = $history->first()?->submitted_at;
    $peak = max(1, ...array_column($monthlyActivity, 'count'));
    $activityTotal = array_sum(array_column($monthlyActivity, 'count'));
@endphp

<x-portal.hero
    eyebrow="Riwayat pengisian"
    title="Jejak masukan"
    accent="yang Anda berikan."
    lead="Bukti setiap kuesioner yang sudah terkirim. Buka salah satu untuk melihat rinciannya."
    :metrics="$history->isEmpty() ? [] : [
        ['value' => $history->count(), 'label' => 'Kuesioner terkirim'],
        ['value' => (int) $years->get($now->format('Y'), 0), 'label' => 'Tahun ini'],
        ['value' => $latest?->diffForHumans() ?? 'Tidak tercatat', 'label' => 'Terakhir mengirim'],
    ]"
/>

@if($history->isEmpty())
    <x-portal.empty icon="history" title="Riwayat masih kosong">
        <p>Kuesioner yang berhasil dikirim akan tercatat di sini, lengkap dengan waktu pengirimannya.</p>
        @if($availableCount > 0)<a class="landing-btn landing-btn-primary" href="{{ route('home', ['tab' => 'survei']) }}">Isi kuesioner pertama <span aria-hidden="true">→</span></a>@endif
    </x-portal.empty>
@else
    <div class="history-layout">
        <section aria-label="Daftar kuesioner terkirim" data-list>
            <x-portal.list-tools :filters="$filters" label="Saring menurut tahun" :searchable="$history->count() > 5" />

            @foreach($history->groupBy(fn ($submission): string => $submission->submitted_at?->format('Y-m') ?? '') as $month => $submissions)
                <section class="history-month" data-list-group>
                    <h2>{{ $month === '' ? 'Tanggal tidak tercatat' : $submissions->first()->submitted_at->translatedFormat('F Y') }}</h2>
                    <div class="portal-accordion history-line">
                        @foreach($submissions as $submission)
                            @php($session = $submission->assessmentSession)
                            @php($name = $session?->name ?: $submission->formVersion?->form?->name ?: 'Kuesioner')
                            @php($sentAt = $submission->submitted_at?->translatedFormat('l, d F Y, H.i') ?? 'Tidak tercatat')
                            <details class="faq-item history-item" data-reveal data-list-row data-tags="{{ $submission->submitted_at?->format('Y') }}" data-name="{{ mb_strtolower($name) }}">
                                <summary>
                                    <span class="history-node" aria-hidden="true"><x-portal.icon name="check" size="16" /></span>
                                    <span class="history-copy"><strong>{{ $name }}</strong><small>Terkirim {{ $submission->submitted_at?->translatedFormat('d M Y, H.i') ?? 'tanpa catatan waktu' }}</small></span>
                                    <span class="faq-toggle" aria-hidden="true"><i></i><i></i></span>
                                </summary>
                                <div class="history-receipt">
                                    <dl>
                                        <div><dt>Diisi sebagai</dt><dd>{{ RespondentType::label($submission->respondent_type) }}</dd></div>
                                        @if($session)<div><dt>Pelaksanaan</dt><dd>{{ $session->delivery_mode === 'online' ? 'Online' : 'Ujian daerah' }}{{ $session->location ? ', '.$session->location : '' }}</dd></div>@endif
                                        <div><dt>Waktu kirim</dt><dd>{{ $sentAt }}</dd></div>
                                        @if($session?->code)<div><dt>Kode kegiatan</dt><dd>{{ $session->code }}</dd></div>@endif
                                    </dl>
                                    <button type="button" class="history-copy-button" data-copy="{{ "Kuesioner: {$name}\nDiisi sebagai: ".RespondentType::label($submission->respondent_type)."\nWaktu kirim: {$sentAt}".($session?->code ? "\nKode kegiatan: {$session->code}" : '') }}" hidden><x-portal.icon name="copy" size="16" /><span data-copy-label aria-live="polite">Salin rincian</span></button>
                                </div>
                            </details>
                        @endforeach
                    </div>
                </section>
            @endforeach
            <x-portal.no-match>Tidak ada riwayat yang cocok.</x-portal.no-match>
        </section>

        <aside class="history-aside">
            <section class="portal-panel" aria-labelledby="activityTitle">
                <h2 id="activityTitle">12 bulan terakhir</h2>
                <p>{{ $activityTotal > 0 ? "{$activityTotal} kuesioner terkirim." : 'Belum ada kuesioner terkirim.' }}</p>
                @if($activityTotal > 0)
                    <ol class="history-bars">
                        @foreach($monthlyActivity as $activity)
                            <li tabindex="0" class="{{ $activity['count'] === 0 ? 'is-zero' : '' }}" style="--value:{{ round($activity['count'] / $peak * 100) }}%;--i:{{ $loop->index }}">
                                <span class="history-bars-tip">{{ $activity['month']->translatedFormat('M Y') }}: <b>{{ $activity['count'] }}</b></span>
                                <i aria-hidden="true"></i>
                                <small aria-hidden="true">{{ mb_substr($activity['month']->translatedFormat('M'), 0, 1) }}</small>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
            @if($availableCount > 0)
                <a class="portal-nudge" href="{{ route('home', ['tab' => 'survei']) }}" data-spotlight><strong>{{ $availableCount }} kuesioner lagi menunggu</strong><span>Lanjut mengisi <i aria-hidden="true">→</i></span></a>
            @endif
        </aside>
    </div>
@endif
