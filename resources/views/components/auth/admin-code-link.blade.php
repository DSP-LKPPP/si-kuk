{{-- Menekan tombol ini langsung mengirim permintaan kode ke admin. --}}
<form method="post" action="{{ route('portal.login-code.request') }}" class="auth-footer">
    @csrf
    {{ $slot }}
    <button type="submit" style="padding:0;border:0;background:none;color:var(--brand);font:inherit;font-weight:700;cursor:pointer">Pakai kode dari admin</button>
</form>
