@php
    $audience = $audience ?? ($link->respondent_type ?? 'peserta');
    $audienceLabel = match ($audience) {
        'pengawas' => 'Pengawas Ujian',
        'pelaksana' => 'Penyelenggara / Pelaksana',
        default => 'Peserta Ujian',
    };
    $user = $user ?? auth()->user();
    $version = $version ?? $link?->formVersion;
    $sections = $version?->sections ?? collect();
    $submitAction = $submitUrl ?? (isset($link) && $link ? url()->current() : route('portal.program.submit', $program));

    $lockedEmail = $user?->email ?? '';
    $lockedDate = $program->starts_at?->toDateString() ?? now()->toDateString();
    $lockedDateFormatted = ($program->starts_at ?? now())->translatedFormat('d F Y');
    $lockedExecutionLabel = $program->name;
    $lockedLocation = $program->delivery_mode === 'online' ? 'Online (Daring)' : ($program->location ?: 'Sesuai Lokasi TUK');

    $proctorOptions = $program->availableProctorOptions();
    $issueHandlerOptions = $program->availableIssueHandlerOptions();

    $defaultProctor = old('main_proctor_name', count($proctorOptions) === 1 ? $proctorOptions[0] : '');
    $defaultIssueHandler = old('issue_handler_name', count($issueHandlerOptions) === 1 ? $issueHandlerOptions[0] : '');
    $hasIssueOld = (string) old('has_issue', '0');
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f6f8fc">
    <title>{{ $program->name }} · Kuesioner {{ $audienceLabel }} · KUK</title>
    <style>
        :root{
            --ink:#172b4d;--muted:#607087;--line:#e3eaf4;--paper:#ffffff;--canvas:#f6f8fc;
            --brand:#155eef;--brand-dark:#1248b8;--brand-soft:#edf4ff;
            --green:#087443;--green-soft:#eaf8f0;--amber:#b54708;--amber-soft:#fff5eb;
            --danger:#b42318;--danger-soft:#fef3f2;
            --shadow:0 12px 32px rgba(20,42,78,.055);--radius:20px;
        }
        *{box-sizing:border-box;margin:0}
        html{scroll-behavior:smooth}
        body{
            background:var(--canvas);color:var(--ink);
            font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;
            font-size:14px;line-height:1.6;-webkit-font-smoothing:antialiased;min-height:100vh;
            display:flex;flex-direction:column;
        }
        a{color:var(--brand);text-decoration:none;font-weight:700}
        a:hover{text-decoration:underline}
        .topbar{
            position:sticky;top:0;z-index:40;background:rgba(255,255,255,.94);
            border-bottom:1px solid var(--line);backdrop-filter:blur(16px);
        }
        .topbar-inner{
            width:min(920px,100% - 32px);margin-inline:auto;min-height:66px;
            display:flex;align-items:center;justify-content:space-between;gap:12px;
        }
        .brand{display:inline-flex;align-items:center;gap:11px;color:inherit;text-decoration:none}
        .brand:hover{text-decoration:none}
        .brand-mark{
            width:38px;height:38px;border-radius:12px;display:grid;place-items:center;
            background:linear-gradient(145deg,#2168e9,#0d3c9e);color:#fff;
            font-weight:850;font-size:11px;letter-spacing:-1px;box-shadow:0 6px 14px rgba(21,94,239,.22);
        }
        .brand-copy{display:flex;flex-direction:column;line-height:1.2}
        .brand-copy strong{font-size:14px}
        .brand-copy span{font-size:11px;color:var(--muted)}
        .btn-back{
            display:inline-flex;align-items:center;gap:7px;min-height:38px;padding:0 14px;
            border:1px solid var(--line);border-radius:11px;background:var(--paper);color:var(--ink);
            font-size:12.5px;font-weight:700;text-decoration:none;
        }
        .btn-back:hover{text-decoration:none;border-color:#b7c8e4}
        .container{
            width:min(880px,100% - 28px);margin:28px auto 56px;display:grid;gap:20px;flex:1;
        }
        .hero-card{
            background:var(--paper);border:1px solid var(--line);border-radius:var(--radius);
            padding:clamp(22px,4vw,32px);box-shadow:var(--shadow);position:relative;overflow:hidden;
        }
        .hero-card::before{
            content:"";position:absolute;inset:0 0 auto 0;height:5px;
            background:linear-gradient(90deg,#155eef,#3b82f6,#06b6d4);
        }
        .pill-row{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:14px}
        .pill{
            display:inline-flex;align-items:center;gap:6px;padding:4px 11px;border-radius:999px;
            font-size:11.5px;font-weight:750;background:var(--brand-soft);color:var(--brand);
        }
        .pill.green{background:var(--green-soft);color:var(--green)}
        .pill.amber{background:var(--amber-soft);color:var(--amber)}
        .hero-card h1{font-size:clamp(21px,3vw,27px);letter-spacing:-.03em;line-height:1.25;margin-bottom:8px}
        .hero-desc{color:var(--muted);font-size:13.5px;margin-bottom:16px}
        .meta-grid{
            display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:10px;
            padding-top:16px;border-top:1px solid var(--line);
        }
        .meta-box{
            background:var(--canvas);border:1px solid var(--line);border-radius:13px;padding:10px 13px;
        }
        .meta-box small{display:block;font-size:11px;color:var(--muted);font-weight:600}
        .meta-box strong{font-size:13px;color:var(--ink)}
        .alert-error{
            background:var(--danger-soft);border:1px solid #fecdca;color:var(--danger);
            border-radius:15px;padding:14px 18px;font-size:13px;font-weight:650;
        }
        .alert-error ul{margin-top:6px;padding-left:18px}
        .section-card{
            background:var(--paper);border:1px solid var(--line);border-radius:var(--radius);
            padding:clamp(20px,3.5vw,28px);box-shadow:var(--shadow);display:grid;gap:18px;
        }
        .section-head{border-bottom:1px solid var(--line);padding-bottom:13px}
        .section-step{
            display:inline-block;font-size:11px;font-weight:800;text-transform:uppercase;
            letter-spacing:.06em;color:var(--brand);margin-bottom:4px;
        }
        .section-head h2{font-size:18px;letter-spacing:-.02em}
        .section-head p{font-size:12.5px;color:var(--muted);margin-top:3px}
        .form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
        .field{display:grid;gap:6px}
        .field.full{grid-column:1 / -1}
        .field-label{display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:13px;font-weight:750;color:var(--ink)}
        .lock-tag{
            display:inline-flex;align-items:center;gap:4px;font-size:10.5px;font-weight:700;
            color:var(--muted);background:var(--canvas);border:1px solid var(--line);
            padding:1px 7px;border-radius:999px;
        }
        .req{color:var(--danger);margin-left:2px}
        .field-help{font-size:12px;color:var(--muted);margin-top:-2px}
        .input,.select,.textarea{
            width:100%;border:1px solid var(--line);border-radius:12px;background:var(--canvas);
            color:var(--ink);font:inherit;font-size:13.5px;padding:10px 13px;transition:border-color .15s,box-shadow .15s;
        }
        .input,.select{min-height:44px}
        .textarea{min-height:96px;resize:vertical}
        .input:focus,.select:focus,.textarea:focus{
            outline:none;border-color:var(--brand);box-shadow:0 0 0 3px rgba(21,94,239,.14);background:var(--paper);
        }
        .input.locked{
            background:rgba(148,163,184,.12);color:var(--muted);border-style:dashed;
            cursor:not-allowed;user-select:none;font-weight:650;
        }
        .input.locked:focus{border-color:var(--line);box-shadow:none;background:rgba(148,163,184,.12)}
        .question-block{
            padding:16px;border:1px solid var(--line);border-radius:15px;background:var(--canvas);
            display:grid;gap:10px;
        }
        .q-num{
            display:inline-flex;align-items:center;justify-content:center;min-width:24px;height:24px;
            padding:0 7px;border-radius:7px;background:var(--brand-soft);color:var(--brand);
            font-size:11.5px;font-weight:800;margin-right:6px;
        }
        .choice-list{display:grid;gap:8px}
        .choice-item{
            display:flex;align-items:center;gap:10px;padding:10px 13px;border:1px solid var(--line);
            border-radius:11px;background:var(--paper);cursor:pointer;font-size:13.5px;font-weight:600;
            transition:border-color .15s,background .15s;
        }
        .choice-item:hover{border-color:#98b6ec}
        .choice-item input{width:17px;height:17px;accent-color:var(--brand);cursor:pointer;flex:none}
        .scale-wrap{
            display:flex;flex-wrap:wrap;align-items:center;gap:8px;padding:8px 0;
        }
        .scale-pill{
            position:relative;display:inline-flex;
        }
        .scale-pill input{position:absolute;opacity:0;pointer-events:none}
        .scale-pill span{
            min-width:44px;height:42px;padding:0 12px;border-radius:11px;border:1px solid var(--line);
            background:var(--paper);display:inline-flex;align-items:center;justify-content:center;
            font-weight:750;cursor:pointer;transition:all .15s;
        }
        .scale-pill input:checked + span{
            background:var(--brand);border-color:var(--brand);color:#fff;box-shadow:0 4px 12px rgba(21,94,239,.25);
        }
        .scale-labels{display:flex;justify-content:space-between;font-size:11.5px;color:var(--muted);font-weight:600}
        .grid-table-wrap{overflow-x:auto}
        .grid-table{width:100%;border-collapse:collapse;font-size:12.5px;background:var(--paper);border-radius:11px;overflow:hidden}
        .grid-table th,.grid-table td{padding:10px 12px;border:1px solid var(--line);text-align:center}
        .grid-table th:first-child,.grid-table td:first-child{text-align:left;font-weight:650}
        .issue-toggle-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
        .issue-box{
            display:grid;gap:14px;padding:18px;border-radius:14px;background:var(--amber-soft);
            border:1px solid #fedf89;animation:fadeIn .18s ease-out;
        }
        @keyframes fadeIn{from{opacity:0;transform:translateY(-4px)}to{opacity:1;transform:translateY(0)}}
        .attendance-box{
            display:grid;gap:14px;padding:16px;border-radius:14px;background:var(--brand-soft);
            border:1px solid #b2ddff;
        }
        .submit-bar{
            background:var(--paper);border:1px solid var(--line);border-radius:var(--radius);
            padding:18px 24px;box-shadow:var(--shadow);display:flex;align-items:center;
            justify-content:space-between;gap:16px;flex-wrap:wrap;
        }
        .submit-btn{
            display:inline-flex;align-items:center;justify-content:center;gap:9px;
            min-height:48px;padding:0 26px;border:0;border-radius:13px;background:var(--brand);
            color:#fff;font-size:14.5px;font-weight:800;cursor:pointer;
            box-shadow:0 8px 20px rgba(21,94,239,.26);transition:background .15s,transform .15s;
        }
        .submit-btn:hover{background:var(--brand-dark)}
        .submit-btn:active{transform:scale(.99)}
        :root[data-theme="dark"]{
            color-scheme:dark;--ink:#e6edf7;--muted:#9fb0c7;--line:#283548;
            --paper:#141d2b;--canvas:#0b1320;--brand:#6ca0ff;--brand-dark:#8fb6ff;--brand-soft:#1b2d48;
            --green:#5dd39e;--green-soft:#133529;--amber:#f7b267;--amber-soft:#2d2114;
            --danger:#fda29b;--danger-soft:#381a1e;
        }
        :root[data-theme="dark"] .topbar{background:rgba(16,25,39,.95)}
        @media(max-width:640px){
            .form-grid,.issue-toggle-grid{grid-template-columns:1fr}
            .submit-bar{flex-direction:column;align-items:stretch}
            .submit-btn{width:100%}
        }
    </style>
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <a href="{{ route('home') }}" class="brand">
            <span class="brand-mark">LKPP</span>
            <span class="brand-copy">
                <strong>Kuesioner Uji Kompetensi</strong>
                <span>Portal Pengisian Terintegrasi</span>
            </span>
        </a>
        <a href="{{ route('home', ['tab' => 'survei']) }}" class="btn-back">← Kembali ke Portal</a>
    </div>
</header>

<main class="container">
    <section class="hero-card">
        <div class="pill-row">
            <span class="pill">Peran: {{ $audienceLabel }}</span>
            <span class="pill green">Status: OPEN</span>
            <span class="pill amber">{{ $program->delivery_mode === 'online' ? 'Ujian Online (Daring)' : 'Ujian Daerah (Onsite)' }}</span>
        </div>
        <h1>{{ $program->name }}</h1>
        <p class="hero-desc">
            {{ $form?->name ?: 'Kuesioner Evaluasi Uji Kompetensi' }}
            @if($program->questionnaireType || $program->questionnaireLevel)
                · {{ $program->questionnaireType?->name }} {{ $program->questionnaireLevel ? '— '.$program->questionnaireLevel->name : '' }}
            @endif
        </p>
        @if(filled($form?->description))
            <div style="font-size:13px;color:var(--muted);margin-bottom:14px">{!! $form->description !!}</div>
        @endif

        <div class="meta-grid">
            <div class="meta-box">
                <small>Lokasi / TUK</small>
                <strong>{{ $lockedLocation }}</strong>
            </div>
            <div class="meta-box">
                <small>Mulai Pengisian</small>
                <strong>{{ $program->starts_at?->translatedFormat('d M Y, H:i') ?: 'Langsung dibuka' }}</strong>
            </div>
            <div class="meta-box">
                <small>Batas Akhir Pengisian</small>
                <strong>{{ $program->ends_at?->translatedFormat('d M Y, H:i') ?: 'Selama status Open' }}</strong>
            </div>
            <div class="meta-box">
                <small>Akun Pengisi</small>
                <strong>{{ $lockedEmail ?: 'Terautentikasi' }}</strong>
            </div>
        </div>
    </section>

    @if($errors->any())
        <div class="alert-error" role="alert">
            <strong>Mohon periksa kembali isian Anda:</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="post" action="{{ $submitAction }}" enctype="multipart/form-data" style="display:grid;gap:20px">
        @csrf
        <input type="hidden" name="audience" value="{{ $audience }}">

        {{-- BAGIAN 1: TEMPLATE ATRIBUT MELEKAT --}}
        <section class="section-card">
            <div class="section-head">
                <span class="section-step">Bagian 1 · Atribut Melekat</span>
                <h2>Identitas & Informasi Pelaksanaan</h2>
                <p>Data pelaksanaan, tanggal, lokasi, dan email terkunci otomatis sesuai jadwal ujian & akun Google Anda untuk mencegah kesalahan input.</p>
            </div>

            <div class="form-grid">
                {{-- DATA TERKUNCI (TIDAK BISA DIEDIT) --}}
                <div class="field">
                    <label class="field-label" for="respondent_email_display">
                        <span>Alamat Email</span>
                        <span class="lock-tag">🔒 Sesuai Akun</span>
                    </label>
                    <input class="input locked" id="respondent_email_display" type="email" value="{{ $lockedEmail }}" readonly tabindex="-1">
                    <input type="hidden" name="respondent_email" value="{{ $lockedEmail }}">
                </div>

                <div class="field">
                    <label class="field-label" for="assessment_date_display">
                        <span>Tanggal Pelaksanaan Ujian</span>
                        <span class="lock-tag">🔒 Sesuai Jadwal</span>
                    </label>
                    <input class="input locked" id="assessment_date_display" type="text" value="{{ $lockedDateFormatted }}" readonly tabindex="-1">
                    <input type="hidden" name="assessment_date" value="{{ $lockedDate }}">
                </div>

                <div class="field">
                    <label class="field-label" for="execution_label_display">
                        <span>{{ $program->delivery_mode === 'online' ? 'Data Pelaksanaan Ujian' : 'Pelaksana Uji Kompetensi' }}</span>
                        <span class="lock-tag">🔒 Terkunci</span>
                    </label>
                    <input class="input locked" id="execution_label_display" type="text" value="{{ $lockedExecutionLabel }}" readonly tabindex="-1">
                    <input type="hidden" name="execution_label" value="{{ $lockedExecutionLabel }}">
                </div>

                <div class="field">
                    <label class="field-label" for="location_display">
                        <span>Lokasi Pelaksanaan / TUK</span>
                        <span class="lock-tag">🔒 Terkunci</span>
                    </label>
                    <input class="input locked" id="location_display" type="text" value="{{ $lockedLocation }}" readonly tabindex="-1">
                    <input type="hidden" name="location" value="{{ $lockedLocation }}">
                </div>

                {{-- DATA PROFIL RESPONDEN --}}
                <div class="field">
                    <label class="field-label" for="respondent_name">
                        <span>Nama Lengkap <span class="req">*</span></span>
                    </label>
                    <input class="input" id="respondent_name" name="respondent_name" value="{{ old('respondent_name', $user?->name) }}" required>
                </div>

                @if($audience === 'peserta')
                    <div class="field">
                        <label class="field-label" for="identity_number"><span>NIK / NIP</span></label>
                        <input class="input" id="identity_number" name="identity_number" value="{{ old('identity_number', $user?->identity_number) }}" placeholder="Masukkan NIK atau NIP Anda">
                    </div>

                    <div class="field">
                        <label class="field-label" for="institution"><span>Asal Instansi <span class="req">*</span></span></label>
                        <input class="input" id="institution" name="institution" value="{{ old('institution', $user?->institution) }}" placeholder="Contoh: Kementerian / Pemerintah Daerah / Instansi" required>
                    </div>

                    <div class="field">
                        <label class="field-label" for="main_proctor_name">
                            <span>{{ $program->delivery_mode === 'online' ? 'Pengawas Ujian / BreakoutRoom' : 'Nama Pengawas Ujian' }} @if($proctorOptions !== [])<span class="req">*</span>@endif</span>
                        </label>
                        @if($proctorOptions !== [])
                            <select class="select" id="main_proctor_name" name="main_proctor_name" required>
                                @if(count($proctorOptions) > 1)
                                    <option value="">— Pilih pengawas ujian —</option>
                                @endif
                                @foreach($proctorOptions as $proctorName)
                                    <option value="{{ $proctorName }}" @selected($defaultProctor === $proctorName)>{{ $proctorName }}</option>
                                @endforeach
                            </select>
                        @else
                            <select class="select" id="main_proctor_name" disabled>
                                <option value="">— Ditentukan oleh Pengelola —</option>
                            </select>
                        @endif
                    </div>

                    <div class="field">
                        <label class="field-label" for="age_group"><span>Kelompok Usia</span></label>
                        <select class="select" id="age_group" name="age_group">
                            <option value="">— Pilih kelompok usia —</option>
                            @foreach(['< 20 Tahun', '21 - 30 Tahun', '31 - 40 Tahun', '41 - 50 Tahun', '> 50 Tahun'] as $ageOpt)
                                <option value="{{ $ageOpt }}" @selected(old('age_group') === $ageOpt)>{{ $ageOpt }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label class="field-label" for="occupation"><span>Pekerjaan</span></label>
                        <select class="select" id="occupation" name="occupation">
                            <option value="">— Pilih pekerjaan —</option>
                            @foreach(['PNS', 'PPPK', 'TNI / Polri', 'Pegawai BUMN / BUMD', 'Swasta / Lainnya'] as $jobOpt)
                                <option value="{{ $jobOpt }}" @selected(old('occupation') === $jobOpt)>{{ $jobOpt }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field full">
                        <label class="field-label" for="education"><span>Pendidikan Terakhir</span></label>
                        <select class="select" id="education" name="education">
                            <option value="">— Pilih pendidikan terakhir —</option>
                            @foreach(['SMA / Sederajat', 'D1 / D2 / D3', 'D4 / S1', 'S2', 'S3'] as $eduOpt)
                                <option value="{{ $eduOpt }}" @selected(old('education') === $eduOpt)>{{ $eduOpt }}</option>
                            @endforeach
                        </select>
                    </div>
                @elseif($audience === 'pengawas')
                    <div class="field">
                        <label class="field-label" for="identity_number"><span>NIP / Nomor Identitas</span></label>
                        <input class="input" id="identity_number" name="identity_number" value="{{ old('identity_number', $user?->identity_number) }}" placeholder="Masukkan NIP Anda">
                    </div>

                    <div class="field full">
                        <label class="field-label" for="institution"><span>Asal Instansi / Unit Kerja</span></label>
                        <input class="input" id="institution" name="institution" value="{{ old('institution', $user?->institution ?: 'LKPP') }}">
                    </div>

                    <div class="field full">
                        <div class="attendance-box">
                            <div>
                                <strong style="font-size:14px;display:block">Verifikasi Kehadiran Peserta (Cross-Check Evaluasi)</strong>
                                <span style="font-size:12px;color:var(--muted)">
                                    Jumlah Peserta Terdaftar di Master Data: <strong>{{ $program->registered_participants !== null ? $program->registered_participants.' Peserta' : 'Belum ditentukan admin' }}</strong>
                                </span>
                            </div>
                            <div class="form-grid">
                                <div class="field">
                                    <label class="field-label" for="present_participants"><span>Jumlah Total Peserta yang Hadir</span></label>
                                    <input class="input" id="present_participants" type="number" min="0" name="present_participants" value="{{ old('present_participants', $program->present_participants ?? $program->registered_participants) }}" placeholder="Masukkan jumlah hadir aktual">
                                </div>
                                <div class="field">
                                    <label class="field-label" for="is_attendance_matched"><span>Apakah Jumlah Hadir Sesuai Daftar Hadir?</span></label>
                                    <select class="select" id="is_attendance_matched" name="is_attendance_matched">
                                        <option value="1" @selected((string) old('is_attendance_matched', '1') === '1')>Ya, Sesuai</option>
                                        <option value="0" @selected((string) old('is_attendance_matched') === '0')>Tidak (Ada Peserta Tidak Hadir / Selisih)</option>
                                    </select>
                                </div>
                                <div class="field full">
                                    <label class="field-label" for="attendance_notes"><span>Catatan Kehadiran (Opsional)</span></label>
                                    <input class="input" id="attendance_notes" name="attendance_notes" value="{{ old('attendance_notes', $program->attendance_notes) }}" placeholder="Contoh: 2 peserta izin sakit, 28 peserta mengikuti ujian hingga selesai">
                                </div>
                            </div>
                        </div>
                    </div>
                @elseif($audience === 'pelaksana')
                    <div class="field">
                        <label class="field-label" for="institution"><span>Instansi Penyelenggara / Pelaksana</span></label>
                        <input class="input locked" id="institution" name="institution" value="{{ $lockedExecutionLabel }}" readonly tabindex="-1">
                    </div>

                    <div class="field">
                        <label class="field-label" for="main_proctor_name">
                            <span>Nama Pengawas Ujian @if($proctorOptions !== [])<span class="req">*</span>@endif</span>
                        </label>
                        @if($proctorOptions !== [])
                            <select class="select" id="main_proctor_name" name="main_proctor_name" required>
                                @if(count($proctorOptions) > 1)
                                    <option value="">— Pilih pengawas ujian —</option>
                                @endif
                                @foreach($proctorOptions as $proctorName)
                                    <option value="{{ $proctorName }}" @selected($defaultProctor === $proctorName)>{{ $proctorName }}</option>
                                @endforeach
                            </select>
                        @else
                            <select class="select" id="main_proctor_name" disabled>
                                <option value="">— Ditentukan oleh Pengelola —</option>
                            </select>
                        @endif
                    </div>

                    <div class="field">
                        <label class="field-label" for="facilitator_name"><span>Nama Pengajar / Fasilitator Pelatihan</span></label>
                        <input class="input" id="facilitator_name" name="facilitator_name" value="{{ old('facilitator_name') }}" placeholder="Isi jika didahului pelatihan (opsional)">
                    </div>
                @endif
            </div>
        </section>

        {{-- BAGIAN PERTANYAAN KUESIONER DINAMIS --}}
        @php $questionCounter = 1; @endphp
        @foreach($sections as $sectionIndex => $section)
            @php
                $activeQuestions = $section->questions->where('is_active', true)->sortBy('sort_order')->values();
            @endphp
            @if($activeQuestions->isNotEmpty())
                <section class="section-card">
                    <div class="section-head">
                        <span class="section-step">Bagian {{ $sectionIndex + 2 }} · Instrumen Evaluasi</span>
                        <h2>{{ $section->title ?: 'Pertanyaan Evaluasi' }}</h2>
                        @if(filled($section->description))
                            <p>{!! $section->description !!}</p>
                        @endif
                    </div>

                    @foreach($activeQuestions as $question)
                        @php
                            $qId = $question->id;
                            $qName = "answers[{$qId}]";
                            $oldVal = old("answers.{$qId}");
                            $config = (array) ($question->config ?? []);
                        @endphp
                        <div class="question-block">
                            <label class="field-label" style="justify-content:flex-start">
                                <span class="q-num">{{ $questionCounter++ }}</span>
                                <span>{!! $question->label !!} @if($question->is_required)<span class="req">*</span>@endif</span>
                            </label>

                            @if(filled($question->help_text))
                                <div class="field-help">{!! $question->help_text !!}</div>
                            @endif

                            @if($question->type === 'textarea')
                                <textarea class="textarea" name="{{ $qName }}" placeholder="{{ $config['placeholder'] ?? 'Tulis jawaban Anda di sini…' }}" @required($question->is_required)>{{ is_scalar($oldVal) ? $oldVal : '' }}</textarea>
                            @elseif($question->type === 'number')
                                <input class="input" type="number" step="any" name="{{ $qName }}" value="{{ is_scalar($oldVal) ? $oldVal : '' }}" placeholder="{{ $config['placeholder'] ?? 'Masukkan angka…' }}" @required($question->is_required)>
                            @elseif($question->type === 'date')
                                <input class="input" type="date" name="{{ $qName }}" value="{{ is_scalar($oldVal) ? $oldVal : '' }}" @required($question->is_required)>
                            @elseif($question->type === 'time')
                                <input class="input" type="time" name="{{ $qName }}" value="{{ is_scalar($oldVal) ? $oldVal : '' }}" @required($question->is_required)>
                            @elseif($question->type === 'file')
                                <input class="input" type="file" name="{{ $qName }}" @required($question->is_required)>
                            @elseif($question->type === 'select')
                                <select class="select" name="{{ $qName }}" @required($question->is_required)>
                                    <option value="">— Pilih jawaban —</option>
                                    @foreach($question->options->where('is_active', true)->sortBy('sort_order') as $option)
                                        <option value="{{ $option->id }}" @selected((string) $oldVal === (string) $option->id || (string) $oldVal === (string) $option->label)>{{ $option->label }}</option>
                                    @endforeach
                                </select>
                            @elseif($question->type === 'radio')
                                <div class="choice-list">
                                    @foreach($question->options->where('is_active', true)->sortBy('sort_order') as $option)
                                        <label class="choice-item">
                                            <input type="radio" name="{{ $qName }}" value="{{ $option->id }}" @checked((string) $oldVal === (string) $option->id || (string) $oldVal === (string) $option->label) @required($question->is_required && $loop->first)>
                                            <span>{{ $option->label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @elseif($question->type === 'checkbox')
                                @php $checkedList = is_array($oldVal) ? array_map('strval', $oldVal) : []; @endphp
                                <div class="choice-list">
                                    @foreach($question->options->where('is_active', true)->sortBy('sort_order') as $option)
                                        <label class="choice-item">
                                            <input type="checkbox" name="{{ $qName }}[]" value="{{ $option->id }}" @checked(in_array((string) $option->id, $checkedList, true) || in_array((string) $option->label, $checkedList, true))>
                                            <span>{{ $option->label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @elseif($question->type === 'linear_scale' || $question->type === 'rating')
                                @php
                                    $min = $question->type === 'rating' ? 1 : (int) ($config['scale_min'] ?? 1);
                                    $max = $question->type === 'rating' ? (int) ($config['rating_max'] ?? 5) : (int) ($config['scale_max'] ?? 5);
                                    if ($max < $min) { $max = $min + 4; }
                                @endphp
                                <div class="scale-wrap">
                                    @for($score = $min; $score <= $max; $score++)
                                        <label class="scale-pill">
                                            <input type="radio" name="{{ $qName }}" value="{{ $score }}" @checked((string) $oldVal === (string) $score) @required($question->is_required && $score === $min)>
                                            <span>{{ $question->type === 'rating' ? '★ '.$score : $score }}</span>
                                        </label>
                                    @endfor
                                </div>
                                @if(!empty($config['min_label']) || !empty($config['max_label']))
                                    <div class="scale-labels">
                                        <span>{{ $config['min_label'] ?? '' }}</span>
                                        <span>{{ $config['max_label'] ?? '' }}</span>
                                    </div>
                                @endif
                            @elseif($question->type === 'multiple_grid' || $question->type === 'checkbox_grid')
                                @php
                                    $rows = array_values(array_filter(array_map(fn ($r) => is_array($r) ? trim((string) ($r['label'] ?? '')) : trim((string) $r), (array) ($config['grid_rows'] ?? []))));
                                    $cols = array_values(array_filter(array_map(fn ($c) => is_array($c) ? trim((string) ($c['label'] ?? '')) : trim((string) $c), (array) ($config['grid_columns'] ?? []))));
                                @endphp
                                <div class="grid-table-wrap">
                                    <table class="grid-table">
                                        <thead>
                                            <tr>
                                                <th>Aspek Penilaian</th>
                                                @foreach($cols as $colLabel)
                                                    <th>{{ $colLabel }}</th>
                                                @endforeach
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($rows as $rIdx => $rowLabel)
                                                <tr>
                                                    <td>{{ $rowLabel }}</td>
                                                    @foreach($cols as $cIdx => $colLabel)
                                                        <td>
                                                            @if($question->type === 'checkbox_grid')
                                                                @php $rowOld = is_array($oldVal[$rIdx] ?? null) ? array_map('strval', $oldVal[$rIdx]) : []; @endphp
                                                                <input type="checkbox" name="{{ $qName }}[{{ $rIdx }}][]" value="{{ $colLabel }}" @checked(in_array($colLabel, $rowOld, true))>
                                                            @else
                                                                <input type="radio" name="{{ $qName }}[{{ $rIdx }}]" value="{{ $colLabel }}" @checked((string) ($oldVal[$rIdx] ?? '') === $colLabel) @required($question->is_required && $cIdx === 0)>
                                                            @endif
                                                        </td>
                                                    @endforeach
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <input class="input" type="text" name="{{ $qName }}" value="{{ is_scalar($oldVal) ? $oldVal : '' }}" placeholder="{{ $config['placeholder'] ?? 'Ketik jawaban Anda…' }}" @required($question->is_required)>
                            @endif
                        </div>
                    @endforeach
                </section>
            @endif
        @endforeach

        {{-- BAGIAN KENDALA TERSTRUKTUR DINAMIS (TABEL SURVEY_SUBMISSION_ISSUES) --}}
        <section class="section-card">
            <div class="section-head">
                <span class="section-step">Bagian Akhir · Catatan Kendala</span>
                <h2>Laporan Kendala Pelaksanaan Ujian</h2>
                <p>Informasikan apabila terdapat kendala teknis maupun non-teknis selama pelaksanaan ujian berlangsung.</p>
            </div>

            <div class="field">
                <label class="field-label"><span>Apakah terdapat kendala selama pelaksanaan ujian? <span class="req">*</span></span></label>
                <div class="issue-toggle-grid">
                    <label class="choice-item">
                        <input type="radio" name="has_issue" value="0" @checked($hasIssueOld !== '1') data-issue-toggle="0">
                        <span>Tidak ada kendala (Berjalan lancar)</span>
                    </label>
                    <label class="choice-item">
                        <input type="radio" name="has_issue" value="1" @checked($hasIssueOld === '1') data-issue-toggle="1">
                        <span>Ya, terdapat kendala</span>
                    </label>
                </div>
            </div>

            <div id="issueDetailsContainer" class="issue-box" style="{{ $hasIssueOld === '1' ? 'display:grid' : 'display:none' }}">
                @if($program->delivery_mode === 'online')
                    <div class="field">
                        <label class="field-label" for="issue_handler_name">
                            <span>Siapa Tim / Petugas yang Menangani Kendala? @if($issueHandlerOptions !== [])<span class="req">*</span>@endif</span>
                        </label>
                        @if($issueHandlerOptions !== [])
                            <select class="select" id="issue_handler_name" name="issue_handler_name" @disabled($hasIssueOld !== '1') @required($hasIssueOld === '1')>
                                @if(count($issueHandlerOptions) > 1)
                                    <option value="">— Pilih tim / petugas penanganan kendala —</option>
                                @endif
                                @foreach($issueHandlerOptions as $handlerName)
                                    <option value="{{ $handlerName }}" @selected($defaultIssueHandler === $handlerName)>{{ $handlerName }}</option>
                                @endforeach
                            </select>
                        @else
                            <select class="select" id="issue_handler_name" disabled>
                                <option value="">— Tim Penanganan Kendala diatur oleh Pengelola —</option>
                            </select>
                        @endif
                    </div>
                @endif
                <div class="field">
                    <label class="field-label" for="issue_description">
                        <span>Detail Kendala yang Dialami <span class="req">*</span></span>
                    </label>
                    <textarea class="textarea" id="issue_description" name="issue_description" placeholder="Jelaskan kendala yang terjadi serta bagaimana penanganannya…" @disabled($hasIssueOld !== '1') @required($hasIssueOld === '1')>{{ old('issue_description') }}</textarea>
                </div>
            </div>
        </section>

        <div class="submit-bar">
            <div style="font-size:12.5px;color:var(--muted)">
                Pastikan seluruh jawaban sudah sesuai sebelum menekan tombol kirim.
            </div>
            <button type="submit" class="submit-btn">
                <span>Kirim Jawaban Kuesioner</span>
                <span aria-hidden="true">→</span>
            </button>
        </div>
    </form>
</main>

<script>
    (() => {
        try {
            const theme = localStorage.getItem('kuk-theme') || 'system';
            document.documentElement.dataset.theme = theme;
        } catch (_) {}

        const issueRadios = document.querySelectorAll('[data-issue-toggle]');
        const issueContainer = document.getElementById('issueDetailsContainer');
        const issueHandlerSelect = document.getElementById('issue_handler_name');
        const issueDescription = document.getElementById('issue_description');

        const syncIssueVisibility = () => {
            const hasIssue = document.querySelector('[data-issue-toggle]:checked')?.value === '1';
            if (issueContainer) {
                issueContainer.style.display = hasIssue ? 'grid' : 'none';
            }
            if (issueHandlerSelect && issueHandlerSelect.name === 'issue_handler_name') {
                issueHandlerSelect.disabled = !hasIssue;
                issueHandlerSelect.required = hasIssue;
            }
            if (issueDescription) {
                issueDescription.disabled = !hasIssue;
                issueDescription.required = hasIssue;
            }
        };

        issueRadios.forEach((radio) => radio.addEventListener('change', syncIssueVisibility));
        syncIssueVisibility();
    })();
</script>
</body>
</html>
