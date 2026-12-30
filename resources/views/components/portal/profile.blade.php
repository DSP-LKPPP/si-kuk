@props(['user', 'initials', 'avatarUrl' => null, 'googleAccount' => null])

@php
    use App\Enums\Participant\Gender;
    use App\Support\RespondentType;

    $isManaged = $user->isManagedByMetabase();
    $participantProfile = $user->participantProfile;
    $mask = fn (?string $number): ?string => filled($number) ? Str::mask($number, '•', 0, -4) : null;
    $managedFacts = $isManaged ? [
        'Nama lengkap' => $user->name,
        'Jenis kelamin' => Gender::tryFrom((int) $participantProfile?->gender)?->label(),
        'Tanggal lahir' => $user->birth_date?->translatedFormat('d F Y'),
        'Email' => $user->email,
        'Nomor telepon' => $user->phone,
        'NIP' => $mask($participantProfile?->nip),
        'NIK' => $mask($participantProfile?->nik),
        'NRP' => $mask($participantProfile?->nrp),
        'Nomor ujian' => $participantProfile?->exam_number,
        'Pendidikan terakhir' => $participantProfile?->last_education,
        'Pekerjaan' => $participantProfile?->employment,
        'Asal instansi' => $user->institution,
    ] : [];

    $roles = $user->getRoleNames()->filter(fn (string $role): bool => RespondentType::isValid($role))->map(fn (string $role): string => RespondentType::label($role))->implode(', ') ?: 'Peserta';
    $checklist = [
        ['field' => 'name', 'label' => 'Nama lengkap'],
        ['field' => 'email', 'label' => 'Email'],
        ['field' => 'identity_number', 'label' => 'NIK / NIP'],
        ['field' => 'institution', 'label' => 'Asal instansi'],
        ['field' => 'birth_date', 'label' => 'Tanggal lahir'],
        ['field' => 'phone', 'label' => 'Nomor telepon'],
    ];
    $filledCount = collect($checklist)->filter(fn (array $item): bool => filled($user->{$item['field']}))->count();
    $progress = (int) round($filledCount / count($checklist) * 100);
@endphp

<x-portal.hero
    eyebrow="Profil saya"
    :title="$isManaged ? 'Data Anda,' : 'Isi sekali,'"
    :accent="$isManaged ? 'sudah tersedia.' : 'terisi otomatis.'"
    lead="Nama, NIK/NIP, dan instansi di sini langsung mengisi bagian identitas setiap kali Anda membuka kuesioner."
/>

<div class="profile-layout" data-profile>
    <aside class="profile-aside">
        <section class="profile-card" aria-label="Pratinjau profil" data-profile-card data-spotlight>
            <div class="profile-card-head"><span>Pratinjau profil</span><b>LKPP</b></div>
            <span class="profile-avatar" aria-hidden="true">@if($avatarUrl)<img src="{{ $avatarUrl }}" alt="">@else<span data-preview="initials">{{ $initials }}</span>@endif</span>
            <strong class="profile-card-name" data-preview="name">{{ $user->name }}</strong>
            <span class="profile-card-role">{{ $roles }}</span>
            <dl>
                <div><dt>NIK / NIP</dt><dd data-preview="identity_number">{{ filled($user->identity_number) ? Str::mask($user->identity_number, '•', 0, -4) : 'Belum diisi' }}</dd></div>
                <div><dt>Instansi</dt><dd data-preview="institution">{{ $user->institution ?: 'Belum diisi' }}</dd></div>
            </dl>
        </section>

        @unless($isManaged)
        <section class="portal-panel" aria-labelledby="profileProgressTitle">
            <div class="profile-progress-head"><h2 id="profileProgressTitle">Kelengkapan</h2><b><span data-profile-percent>{{ $progress }}</span>%</b></div>
            <div class="profile-progress-bar" aria-hidden="true"><i style="--value:{{ $progress / 100 }}" data-profile-bar></i></div>
            <ul class="profile-checklist">
                @foreach($checklist as $item)
                    <li class="{{ filled($user->{$item['field']}) ? 'is-done' : '' }}" data-check="{{ $item['field'] }}"><a href="#profile-{{ $item['field'] }}"><span aria-hidden="true"><x-portal.icon name="check" size="14" /></span>{{ $item['label'] }}<small data-check-state>{{ filled($user->{$item['field']}) ? 'Terisi' : 'Lengkapi' }}</small></a></li>
                @endforeach
            </ul>
        </section>
        @endunless
    </aside>

    <div class="profile-main">
        @if($isManaged)
        <section class="portal-panel" aria-labelledby="profileIdentityTitle">
            <h2 id="profileIdentityTitle">Data diri</h2>
            <p>Data ini mengikuti database utama LKPP dan tidak dapat diubah di sini. Jika ada yang keliru, perbaiki di <a class="text-link" href="{{ config('services.lkpp.profile_url') }}" target="_blank" rel="noopener">Profil Katalog Layanan LKPP</a>. Untuk instansi atau pendidikan, sampaikan lewat menu Bantuan.</p>
            <dl class="profile-facts">
                @foreach($managedFacts as $label => $value)
                    <div><dt>{{ $label }}</dt><dd>{{ filled($value) ? $value : 'Tidak tercatat' }}</dd></div>
                @endforeach
            </dl>
        </section>
        @else
        <form method="post" action="{{ route('portal.profile.update') }}" class="portal-panel profile-form" data-profile-form>
            @csrf
            @method('put')

            <section aria-labelledby="profileIdentityTitle">
                <h2 id="profileIdentityTitle">Data diri</h2>
                <p>Tulis sesuai data pendaftaran agar kegiatan Anda mudah dikenali.</p>
                <div class="profile-fields">
                    <x-portal.field class="is-wide" bag="profile" name="name" label="Nama lengkap" :value="$user->name" maxlength="255" autocomplete="name" required />
                    <x-portal.field bag="profile" name="identity_number" label="NIK / NIP" :value="$user->identity_number" maxlength="50" inputmode="numeric" autocomplete="off" placeholder="16 digit NIK atau 18 digit NIP" optional>
                        <p class="portal-field-hint" data-identity-hint aria-live="polite">Dipakai untuk mencocokkan Anda dengan daftar peserta.</p>
                    </x-portal.field>
                    <x-portal.field bag="profile" name="birth_date" label="Tanggal lahir" type="date" :value="$user->birth_date?->format('Y-m-d')" min="1900-01-01" :max="now()->subDay()->toDateString()" autocomplete="bday" hint="Memilih kelompok usia secara otomatis di kuesioner." optional />
                </div>
            </section>

            <section aria-labelledby="profileContactTitle">
                <h2 id="profileContactTitle">Instansi dan kontak</h2>
                <p>Email juga dipakai untuk masuk dan menerima tautan atur ulang password.</p>
                <div class="profile-fields">
                    <x-portal.field bag="profile" name="institution" label="Asal instansi" :value="$user->institution" maxlength="191" autocomplete="organization" placeholder="Contoh: Pemerintah Kota Makassar" optional />
                    <x-portal.field bag="profile" name="phone" label="Nomor telepon" type="tel" :value="$user->phone" maxlength="30" autocomplete="tel" placeholder="Contoh: 0812 3456 7890" optional />
                    <x-portal.field bag="profile" name="email" label="Email" type="email" :value="$user->email" maxlength="255" autocomplete="email" required />
                    <div data-email-confirmation>
                        <x-portal.field bag="profile" name="current_password" label="Password saat ini" type="password" autocomplete="current-password" hint="Hanya diperlukan bila email diganti." />
                    </div>
                </div>
            </section>

            <div class="profile-save" data-profile-save>
                <span data-profile-status role="status"></span>
                <button type="reset" class="landing-btn landing-btn-light" data-profile-reset>Batalkan</button>
                <button type="submit" class="landing-btn landing-btn-primary">Simpan profil</button>
            </div>
        </form>
        @endif

        <section class="portal-panel" aria-labelledby="profileSecurityTitle" data-reveal>
            <h2 id="profileSecurityTitle">Keamanan akun</h2>
            <dl class="profile-facts">
                <div><dt>Cara masuk</dt><dd>{{ $googleAccount ? 'Google dan email' : 'Email dan password' }}</dd>@if($googleAccount?->provider_email)<small>Terhubung ke {{ $googleAccount->provider_email }}</small>@endif</div>
                <div><dt>Terakhir masuk</dt><dd>{{ $user->last_login_at?->translatedFormat('d M Y, H.i') ?? 'Belum tercatat' }}</dd></div>
                <div><dt>Bergabung</dt><dd>{{ $user->created_at?->translatedFormat('d M Y') ?? 'Tidak tercatat' }}</dd></div>
            </dl>
            <div class="portal-accordion">
                <details class="faq-item" @if($errors->password->any()) open @endif>
                    <summary><span class="faq-question">Ganti password</span><span class="faq-toggle" aria-hidden="true"><i></i><i></i></span></summary>
                    @if($user->uses_temporary_password)
                        <p>Anda belum punya password sendiri. <a href="{{ route('portal.password.setup') }}">Buat password</a></p>
                    @else
                    <form method="post" action="{{ route('portal.profile.password') }}" class="profile-password" data-password-form>
                        @csrf
                        @method('put')
                        <input type="hidden" name="username" value="{{ $user->email }}" autocomplete="username">
                        <x-portal.field bag="password" name="current_password" label="Password saat ini" type="password" autocomplete="current-password" required :hint="$googleAccount ? 'Biasa masuk lewat Google dan belum punya password? Keluar, lalu pilih Lupa password untuk membuatnya.' : null" />
                        <div class="profile-fields">
                            <x-portal.field bag="password" name="password" label="Password baru" type="password" autocomplete="new-password" minlength="8" required data-password-new>
                                <div class="profile-strength" data-strength="0" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
                                <p class="portal-field-hint" data-strength-hint aria-live="polite">Minimal 8 karakter.</p>
                            </x-portal.field>
                            <x-portal.field bag="password" name="password_confirmation" label="Ulangi password baru" type="password" autocomplete="new-password" required data-password-confirm>
                                <p class="portal-field-hint" data-confirm-hint aria-live="polite"></p>
                            </x-portal.field>
                        </div>
                        <button type="submit" class="landing-btn landing-btn-primary">Ganti password</button>
                        <p class="portal-field-hint">Perangkat lain yang sedang masuk ke akun ini akan dikeluarkan.</p>
                    </form>
                    @endif
                </details>
            </div>
        </section>
    </div>
</div>
