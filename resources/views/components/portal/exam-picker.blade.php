@props(['questionnaires'])

@php
    use App\Enums\Assessment\ExamScheme;
    use App\Http\Controllers\ExamSyncRequestController;
    use App\Support\RespondentType;
@endphp

{{-- Pilihan kuesioner bagi akun yang ujiannya belum terhubung ke data PPSDM. --}}
<section class="portal-panel" aria-labelledby="examPickerTitle">
    <h2 id="examPickerTitle">Pilih kuesioner sesuai ujian Anda</h2>
    <p class="home-muted">Data ujian Anda belum terhubung dengan PPSDM. Anda tetap bisa mengisi: pilih ujian yang Anda ikuti dan peran Anda.</p>
    <ul class="exam-picker">
        @foreach($questionnaires as $scheme => $roles)
            @php($schemeLabel = ExamScheme::from($scheme)->getLabel())
            <li>
                <h3>{{ $schemeLabel }}</h3>
                <div class="exam-picker-roles">
                    @foreach($roles as $role)
                        <a href="{{ route('home', ['tab' => ExamSyncRequestController::TAB, 'skema' => $scheme, 'peran' => $role]) }}#examSyncFormTitle" aria-label="Isi kuesioner {{ $schemeLabel }} sebagai {{ RespondentType::label($role) }}">{{ RespondentType::label($role) }} <span aria-hidden="true">→</span></a>
                    @endforeach
                </div>
            </li>
        @endforeach
    </ul>
</section>
