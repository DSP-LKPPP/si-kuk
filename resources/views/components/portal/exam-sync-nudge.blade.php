@props(['openCount' => 0])

<a {{ $attributes->class('portal-nudge') }} href="{{ route('home', ['tab' => App\Http\Controllers\ExamSyncRequestController::TAB]) }}" data-spotlight>
    <strong>{{ $openCount > 0 ? "{$openCount} pengajuan ujian sedang diproses" : 'Ujian Anda belum muncul?' }}</strong>
    <span>{{ $openCount > 0 ? 'Lihat statusnya' : 'Isi kuesionernya sekarang, datanya menyusul' }} <i aria-hidden="true">→</i></span>
</a>
