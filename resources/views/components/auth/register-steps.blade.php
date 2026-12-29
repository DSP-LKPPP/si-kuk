@props(['current'])

<ol class="auth-steps" aria-label="Langkah pendaftaran">
    @foreach ([1 => 'Email', 2 => 'Kode verifikasi', 3 => 'Data akun'] as $number => $label)
        <li data-state="{{ $number < $current ? 'done' : ($number === $current ? 'current' : 'next') }}" @if($number === $current) aria-current="step" @endif>{{ $number }}. {{ $label }}</li>
    @endforeach
</ol>
