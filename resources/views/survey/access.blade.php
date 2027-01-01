@php
    $audience = $audience ?? ($link->respondent_type ?? 'peserta');
    $audienceLabel = match ($audience) {
        'pengawas' => 'Pengawas Ujian',
        'pelaksana' => 'Penyelenggara / Pelaksana',
        'asesor' => 'Asesor Kompetensi',
        'tim_layanan' => 'Tim Layanan LKPP',
        default => 'Peserta Ujian',
    };

    $user = $user ?? auth()->user();
    $version = $version ?? $link?->formVersion;
    $sections = $version?->sections ?? collect();
    $submitAction = $submitUrl ?? (isset($link) && $link ? url()->current() : route('portal.program.submit', $program));

    $lockedEmail = $user?->email ?? '';
    $lockedIdentity = \App\Support\RespondentIdentity::lockedFor($user, $audience);
    $isAttendanceLocked = $program->isAttendanceManagedByMetabase();
    $lockedDate = $program->starts_at?->toDateString() ?? now()->toDateString();
    $lockedDateFormatted = ($program->starts_at ?? now())->translatedFormat('d F Y');
    $lockedExecutionLabel = $program->name;
    $lockedLocation = $program->displayLocation() ?? ($program->isOnline() ? 'Online (Daring)' : 'Sesuai Lokasi TUK');

    $proctorOptions = $program->availableProctorOptions();
    $issueHandlerOptions = $program->availableIssueHandlerOptions();
    $issueHandlerGroups = array_filter([
        'Tim penanganan kendala' => $issueHandlerOptions,
        'Pengawas yang bertugas' => array_diff($program->assignedProctorNames(), $issueHandlerOptions),
    ]);
    $otherHandler = \App\Services\SurveySubmissionService::OTHER_ISSUE_HANDLER;
    $unknownHandler = \App\Services\SurveySubmissionService::UNKNOWN_ISSUE_HANDLER;

    $defaultProctor = old('main_proctor_name', count($proctorOptions) === 1 ? $proctorOptions[0] : '');
    $handlerOld = (string) old('issue_handler_name');
    $hasIssueOld = (string) old('has_issue', '0');

    $isDemo = (bool) ($isDemo ?? false);
    $demoInfo = $demoInfo ?? [];
    $previewQuestionId = $previewQuestionId ?? null;
    $previewScope = $previewScope ?? 'question';
    $portalUrl = $isDemo ? ($demoExitUrl ?? url('/admin')) : route('home', ['tab' => 'survei']);
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f6f8fc">
    <title>{{ $program->name }} · Kuesioner {{ $audienceLabel }} · KUK</title>
    @if($isDemo)
    {{-- Di dalam bingkai perangkat, bilah demo dan tautan keluar sudah ada di luar bingkai. --}}
    <script>if (window.self !== window.top) document.documentElement.classList.add('is-framed');</script>
    <style>
        .framed-label,.is-framed .demo-bar,.is-framed .demo-label{display:none}
        .is-framed .framed-label{display:inline}
        .is-framed .topbar a{pointer-events:none}
        .is-framed:not([data-frame="laptop"]) *{scrollbar-width:none}
    </style>
    @endif
    <style>
        :root{
            --ink:#0f172a;--muted:#64748b;--line:#e2e8f0;--paper:#ffffff;--canvas:#f8fafc;
            --brand:#155eef;--brand-dark:#104ac0;--brand-soft:#edf4ff;
            --green:#059669;--green-soft:#ecfdf5;--amber:#d97706;--amber-soft:#fffbeb;
            --danger:#dc2626;--danger-soft:#fef2f2;
            --shadow:0 10px 25px -5px rgba(15,23,42,.04), 0 8px 10px -6px rgba(15,23,42,.04);
            --radius:16px;
        }
        *{box-sizing:border-box;margin:0}
        html,body{
            height:100%;
            height:100dvh;
            overflow:hidden;
        }
        body{
            background:var(--canvas);color:var(--ink);
            font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;
            font-size:14px;line-height:1.5;-webkit-font-smoothing:antialiased;
            display:flex;flex-direction:column;
        }
        a{color:var(--brand);text-decoration:none;font-weight:700}
        a:hover{text-decoration:underline}

        /* Banner Mode Demo (pratinjau pengelola, jawaban tidak disimpan) */
        .demo-bar{
            flex:none;z-index:41;background:#fff7e6;border-bottom:1px solid #f5c26b;color:#7a4b00;
            font-size:12px;line-height:1.35;
        }
        .demo-bar-inner{
            width:min(1360px,100% - 24px);margin-inline:auto;padding:7px 0;
            display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;
        }
        .demo-bar strong{font-weight:850;letter-spacing:.02em}
        .demo-bar .demo-meta{color:#946200}
        .demo-bar-actions{display:flex;gap:6px;flex-wrap:wrap}
        .demo-bar-actions a{
            display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border-radius:999px;
            border:1px solid #f5c26b;background:#fff;color:#7a4b00;font-weight:750;font-size:11.5px;
        }
        .demo-bar-actions a:hover{text-decoration:none;background:#ffefcc}
        :root[data-theme="dark"] .demo-bar{background:#3a2a0a;border-color:#7a5a1a;color:#ffd58a}
        :root[data-theme="dark"] .demo-bar .demo-meta{color:#e8b860}
        :root[data-theme="dark"] .demo-bar-actions a{background:#2a1f08;border-color:#7a5a1a;color:#ffd58a}

        /* Topbar Header */
        .topbar{
            flex:none;height:52px;background:rgba(255,255,255,.96);
            border-bottom:1px solid var(--line);backdrop-filter:blur(16px);z-index:40;
        }
        .topbar-inner{
            width:min(1360px,100% - 24px);margin-inline:auto;height:100%;
            display:flex;align-items:center;justify-content:space-between;gap:12px;
        }
        .brand{display:inline-flex;align-items:center;gap:10px;color:inherit;text-decoration:none}
        .brand:hover{text-decoration:none}
        .brand-mark{
            width:32px;height:32px;border-radius:9px;display:grid;place-items:center;
            background:linear-gradient(145deg,#2168e9,#0d3c9e);color:#fff;
            font-weight:850;font-size:10px;letter-spacing:-1px;box-shadow:0 4px 10px rgba(21,94,239,.2);
        }
        .brand-copy{display:flex;flex-direction:column;line-height:1.15}
        .brand-copy strong{font-size:13px}
        .brand-copy span{font-size:10.5px;color:var(--muted)}
        .topbar-actions{display:flex;align-items:center;gap:8px}
        .btn-topbar{
            display:inline-flex;align-items:center;gap:6px;min-height:34px;padding:0 12px;
            border:1px solid var(--line);border-radius:9px;background:var(--paper);color:var(--ink);
            font-size:11.5px;font-weight:700;text-decoration:none;cursor:pointer;transition:all .15s;
        }
        .btn-topbar:hover{border-color:#b7c8e4;background:var(--canvas)}
        .btn-menu-progress{color:var(--brand);font-weight:800}

        /* Shell 1 Layar Penuh */
        .shell{
            flex:1;min-height:0;width:100%;max-width:860px;margin-inline:auto;
            display:flex;flex-direction:column;gap:10px;padding:10px 12px;
        }
        .card{background:var(--paper);border:1px solid var(--line);border-radius:var(--radius);box-shadow:var(--shadow)}

        /* Hirarki Kartu Info Program */
        .program-card{
            padding:14px;position:relative;overflow:hidden;flex:none;
            background:var(--paper);box-shadow:0 12px 28px -8px rgba(21,94,239,.08);
        }
        .program-card::before{
            content:"";position:absolute;inset:0 0 auto 0;height:4px;
            background:linear-gradient(90deg,#155eef 0%,#3b82f6 50%,#06b6d4 100%);
        }
        .pill-row{display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin-bottom:8px}
        .pill{
            display:inline-flex;align-items:center;gap:4px;padding:3px 9px;border-radius:999px;
            font-size:10.5px;font-weight:750;background:var(--brand-soft);color:var(--brand);
            border:1px solid #c7dcfd;letter-spacing:.02em;
        }
        .pill.green{background:var(--green-soft);color:var(--green);border-color:#bbf7d0}
        .pill.amber{background:var(--amber-soft);color:var(--amber);border-color:#fde68a}
        .program-card h1{
            font-size:16px;font-weight:850;letter-spacing:-.02em;line-height:1.25;margin-bottom:4px;color:var(--ink);
        }
        .program-card .hero-desc{
            color:var(--muted);font-size:11.5px;line-height:1.4;margin-bottom:6px;
        }

        /* Modern Metadata Grid with SVG Icons */
        .meta-mini{
            display:grid;gap:6px;margin-top:8px;padding-top:10px;border-top:1px dashed var(--line);
            font-size:11px;color:var(--muted);
        }
        .meta-item{
            display:flex;align-items:center;gap:8px;min-width:0;
        }
        .meta-item svg{
            width:14px;height:14px;color:#64748b;flex:none;stroke-width:2;
        }
        .meta-item span{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .meta-item b{color:var(--ink);font-weight:700}

        /* Progress Card */
        .progress-card{display:flex;padding:10px 14px;align-items:center;gap:12px;flex:none}
        @property --p{syntax:'<number>';inherits:false;initial-value:0}
        .ring{
            --p:0;width:44px;height:44px;border-radius:50%;flex:none;display:grid;place-items:center;
            background:conic-gradient(var(--brand) calc(var(--p)*1%),var(--line) 0);transition:--p .5s;
        }
        .ring::after{
            content:attr(data-label);width:34px;height:34px;border-radius:50%;background:var(--paper);
            display:grid;place-items:center;font-size:11px;font-weight:800;color:var(--ink);
        }
        .progress-copy strong{display:block;font-size:12.5px;line-height:1.2}
        .progress-copy span{font-size:11px;color:var(--muted)}

        /* Daftar bagian dan soal di laci */
        .steps-card{padding:8px;flex:none}
        .steps-title{font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.07em;color:var(--muted);padding:4px 8px 6px}
        .step-list{list-style:none;padding:0;display:flex;flex-direction:column;gap:3px}
        .step-group{flex:none;position:relative}
        .step-group[hidden],.step-item[hidden]{display:none}
        .step-head{
            display:flex;align-items:center;gap:8px;width:100%;padding:7px 9px;border:0;
            border-radius:9px;background:transparent;color:var(--ink);font:inherit;text-align:left;
            cursor:pointer;transition:all .2s cubic-bezier(.2,.8,.2,1);
        }
        .step-head:hover{background:var(--canvas)}
        .step-badge{
            width:24px;height:24px;border-radius:50%;flex:none;display:grid;place-items:center;
            font-size:11px;font-weight:800;border:2px solid var(--line);background:var(--paper);
            color:var(--muted);transition:all .3s cubic-bezier(.2,.8,.2,1);
        }
        .step-head-text{display:block;min-width:0;flex:1}
        .step-head-text strong{display:block;font-size:12.5px;line-height:1.3}
        .step-head-text small{display:block;font-size:10.5px;color:var(--muted)}

        /* Aturan Warna Stepper: Kalau belum selesai default saja, kalau sudah selesai barulah hijau */
        .step-group.is-active .step-head{background:var(--brand-soft)}
        .step-group.is-active .step-badge{border-color:var(--brand);background:var(--brand);color:#fff;box-shadow:0 0 0 3px rgba(21,94,239,.18)}
        .step-group.is-done .step-head{border-color:#bbf7d0}
        .step-group.is-done .step-badge{border-color:var(--green);background:var(--green);color:#fff}

        /* Sub items pertanyaan di dalam accordion step (hanya terbuka untuk step yang aktif) */
        .step-items{
            list-style:none;padding:2px 0 2px 14px;margin:2px 0 4px 11px;border-left:2px solid var(--line);
            display:none;
        }
        .step-group.is-active .step-items{
            display:grid;gap:2px;
        }
        .step-item{
            display:flex;align-items:center;gap:6px;width:100%;padding:4px 6px;border:0;border-radius:6px;
            background:transparent;font:inherit;font-size:11px;color:var(--muted);text-align:left;cursor:pointer;
            transition:background .15s,color .15s,transform .15s;
        }
        .step-item:hover{background:var(--canvas);color:var(--ink)}
        .step-item .dot{width:6px;height:6px;border-radius:50%;background:var(--line);flex:none;transition:all .2s}
        .step-item span.txt{min-width:0;line-height:1.35}
        .step-item.is-answered .dot{background:var(--green)}
        .step-item.is-current{color:var(--brand);font-weight:750;background:var(--brand-soft);transform:translateX(2px)}
        .step-item.is-current .dot{background:var(--brand);box-shadow:0 0 0 3px rgba(21,94,239,.18)}

        .stage{min-height:0;flex:1;display:flex;flex-direction:column;gap:8px}
        .brand,.brand-copy{min-width:0}
        .brand-copy > *{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .stage-notes{display:grid;gap:6px;max-height:16vh;overflow-y:auto;flex:none}
        .stage-notes:not(:has(*)){display:none}
        .alert-error{background:var(--danger-soft);border:1px solid #fecdca;color:var(--danger);border-radius:12px;padding:8px 12px;font-size:12px;font-weight:650}
        .alert-error ul{margin-top:3px;padding-left:16px}

        #surveyForm{flex:1;min-height:0;display:flex;flex-direction:column;gap:8px}
        .pages{position:relative;flex:1;min-height:0}
        .page{
            display:none;height:100%;overflow-y:auto;overscroll-behavior:contain;scroll-behavior:smooth;
            background:var(--paper);border:1px solid var(--line);border-radius:var(--radius);box-shadow:var(--shadow);
            padding:24px 28px;align-content:start;gap:18px;scrollbar-width:thin;
        }
        .page::-webkit-scrollbar{width:6px}
        .page::-webkit-scrollbar-thumb{background:#cdd7e5;border-radius:4px}
        .page.is-active{display:grid}
        .page.enter-next{animation:enterNext .35s cubic-bezier(.2,.8,.2,1)}
        .page.enter-prev{animation:enterPrev .35s cubic-bezier(.2,.8,.2,1)}
        @keyframes enterNext{from{opacity:0;transform:translateX(20px)}to{opacity:1;transform:none}}
        @keyframes enterPrev{from{opacity:0;transform:translateX(-20px)}to{opacity:1;transform:none}}
        .page.shake{animation:shake .38s}
        @keyframes shake{20%,60%{transform:translateX(-6px)}40%,80%{transform:translateX(6px)}}

        .section-head{
            border-bottom:1px solid var(--line);padding-bottom:12px;margin-bottom:4px;
        }
        .section-step{
            display:inline-flex;align-items:center;gap:6px;font-size:10.5px;font-weight:800;
            text-transform:uppercase;letter-spacing:.06em;color:var(--brand);margin-bottom:4px;
        }
        .section-head h2{font-size:18px;letter-spacing:-.02em;line-height:1.35}
        .section-head p{font-size:12px;color:var(--muted);margin-top:3px}
        .section-head p a{color:inherit;font-weight:700;text-decoration:underline;text-underline-offset:2px}

        .form-intro{font-size:13px;line-height:1.6;color:var(--ink);margin:6px 0 10px}
        .section-guide{font-size:12.5px;color:var(--muted)}
        .section-guide summary{cursor:pointer;font-weight:700;width:fit-content}
        .section-guide > div{margin-top:4px;line-height:1.6}

        .form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
        .field{display:grid;gap:5px;min-width:0}
        .field.full{grid-column:1 / -1}
        .field-label{display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:12.5px;font-weight:750;color:var(--ink)}
        .lock-tag{display:inline-flex;font-size:0;color:var(--muted)}
        .lock-tag svg{width:12px;height:12px}
        .req{color:var(--danger);margin-left:2px}
        .field-help{font-size:12px;color:var(--muted)}
        .input,.select,.textarea{
            width:100%;min-width:0;border:1px solid var(--line);border-radius:10px;background:var(--canvas);color:var(--ink);
            font:inherit;font-size:14px;padding:9px 12px;transition:border-color .15s,box-shadow .15s,background .15s;
        }
        .input,.select{min-height:42px}
        .textarea{min-height:100px;resize:vertical}
        .input:focus,.select:focus,.textarea:focus{outline:none;border-color:var(--brand);box-shadow:0 0 0 3px rgba(21,94,239,.14);background:var(--paper)}
        .is-invalid{border-color:var(--danger)!important;box-shadow:0 0 0 3px rgba(180,35,24,.12)!important}
        .input.locked{background:rgba(148,163,184,.12);color:var(--muted);border-style:dashed;cursor:not-allowed;user-select:none;font-weight:650}
        .input.locked:focus{border-color:var(--line);box-shadow:none;background:rgba(148,163,184,.12)}

        /* Single Question Focus Block (1 Pertanyaan 1 Jawaban) */
        .single-question-wrap{
            display:grid;gap:18px;
        }
        .question-title{display:flex;gap:12px;align-items:flex-start;font-size:16px;font-weight:750;line-height:1.45}
        .q-num{
            display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;
            padding:0 6px;border-radius:9px;background:var(--brand-soft);color:var(--brand);font-size:13px;font-weight:850;flex:none;transition:all .25s;
        }
        .q-error{
            display:none;font-size:12.5px;font-weight:700;color:var(--danger);
            background:var(--danger-soft);border:1px solid #fecaca;padding:8px 12px;border-radius:9px;
        }
        .page.has-error .q-error{display:block;animation:fadeIn .25s}

        /* Choice item */
        .choice-list{display:grid;gap:8px}
        .choice-item{
            position:relative;display:flex;align-items:center;gap:11px;padding:12px 14px;border:1.5px solid var(--line);
            border-radius:12px;background:var(--paper);cursor:pointer;font-size:14px;font-weight:600;overflow:hidden;
            transition:border-color .18s,background .18s,transform .12s,box-shadow .15s;
        }
        .choice-item:hover{border-color:#98b6ec;transform:translateY(-1px);box-shadow:0 4px 12px rgba(20,42,78,.04)}
        .choice-item:active{transform:scale(.99)}
        .choice-item:has(input:checked){border-color:var(--brand);background:var(--brand-soft);color:var(--ink)}
        .choice-item input{width:18px;height:18px;accent-color:var(--brand);cursor:pointer;flex:none}
        .choice-other{flex-wrap:wrap;cursor:default}
        .choice-other > label{cursor:pointer;flex:none}
        .choice-item .other-input{flex:1 1 220px;width:auto;min-width:0;height:auto;padding:8px 12px;font-weight:500;accent-color:initial;cursor:text}
        .select + .other-input{margin-top:10px}
        .input[hidden]{display:none}
        .issue-box .input,.issue-box .select,.issue-box .textarea{background:var(--paper)}
        .choice-note{display:grid;gap:6px;margin:-2px 0 4px;padding:2px 0 2px 16px;border-left:3px solid var(--brand);animation:fadeIn .25s ease-out}
        .choice-note[hidden]{display:none}
        .choice-note label{font-size:13px;font-weight:700}
        .choice-note label small{font-weight:500;color:var(--muted)}
        .choice-note :is(.input,.textarea){background:var(--paper)}
        .choice-note .textarea{min-height:84px}
        .ripple{position:absolute;border-radius:50%;background:rgba(21,94,239,.22);transform:scale(0);animation:ripple .5s ease-out;pointer-events:none}
        @keyframes ripple{to{transform:scale(4);opacity:0}}

        /* Linear Scale Pill */
        .scale-wrap{display:grid;grid-auto-flow:column;grid-auto-columns:minmax(0,1fr);gap:8px}
        .scale-pill{position:relative;display:flex;min-width:0}
        .scale-pill input{position:absolute;opacity:0;pointer-events:none}
        .scale-pill span{
            width:100%;height:44px;border-radius:11px;border:1.5px solid var(--line);background:var(--paper);
            display:flex;align-items:center;justify-content:center;font-weight:800;font-size:14px;cursor:pointer;
            transition:all .18s cubic-bezier(.2,.8,.2,1);white-space:nowrap;
        }
        .scale-pill span:hover{border-color:#98b6ec;transform:translateY(-1px)}
        .scale-pill input:checked + span{background:var(--brand);border-color:var(--brand);color:#fff;box-shadow:0 6px 14px rgba(21,94,239,.28);animation:pop .25s}
        @keyframes pop{50%{transform:scale(1.08)}}
        .scale-labels{display:flex;justify-content:space-between;gap:6px;font-size:11.5px;color:var(--muted);font-weight:600}

        /* Tables & Issues */
        .grid-table-wrap{max-width:100%;overflow-x:auto}
        .grid-table{width:100%;border-collapse:collapse;font-size:12.5px;background:var(--paper)}
        .grid-table th,.grid-table td{padding:10px 12px;border:1px solid var(--line);text-align:center}
        .grid-table th:first-child,.grid-table td:first-child{text-align:left;font-weight:650}
        .grid-table input{width:17px;height:17px;accent-color:var(--brand)}
        .issue-toggle-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px}
        .issue-box{display:grid;gap:12px;padding:14px;border-radius:12px;background:var(--amber-soft);border:1px solid #fedf89;animation:fadeIn .25s ease-out}
        @keyframes fadeIn{from{opacity:0;transform:translateY(-4px)}to{opacity:1;transform:translateY(0)}}
        .attendance-box{display:grid;gap:10px;padding:14px;border-radius:12px;background:var(--brand-soft);border:1px solid #b2ddff}

        /* Pager Bawah */
        .pager{flex:none;padding:10px 16px;display:grid;gap:8px;background:var(--paper);border:1px solid var(--line);border-radius:var(--radius);box-shadow:var(--shadow)}
        .pager-top{display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:11.5px;color:var(--muted);font-weight:650;min-width:0}
        .pager-top > span:first-child{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .pager-top b{color:var(--ink);white-space:nowrap}
        .bar{height:5px;border-radius:99px;background:var(--line);overflow:hidden}
        .bar > i{display:block;height:100%;width:0;border-radius:inherit;background:linear-gradient(90deg,#155eef,#06b6d4);transition:width .45s cubic-bezier(.2,.8,.2,1)}
        .pager-row{display:flex;align-items:center;gap:8px;min-width:0}
        .nums{flex:1;min-width:0;display:flex;justify-content:center;gap:6px;overflow-x:auto;scroll-behavior:smooth;padding:2px;scrollbar-width:none}
        .nums::-webkit-scrollbar{display:none}
        .num{
            position:relative;overflow:hidden;min-width:34px;height:34px;padding:0 6px;border-radius:9px;border:1.5px solid var(--line);flex:none;
            background:var(--paper);color:var(--muted);font:inherit;font-size:12px;font-weight:750;cursor:pointer;
            display:inline-flex;align-items:center;justify-content:center;transition:all .18s cubic-bezier(.2,.8,.2,1);
        }
        .num.is-answered{background:var(--green-soft);border-color:#86efac;color:var(--green)}
        .num.is-current{background:var(--brand);border-color:var(--brand);color:#fff;transform:scale(1.08);box-shadow:0 4px 12px rgba(21,94,239,.28)}
        .num.is-error{border-color:var(--danger);color:var(--danger);background:var(--danger-soft)}
        .nav-btn{
            position:relative;overflow:hidden;display:inline-flex;align-items:center;justify-content:center;gap:5px;min-height:38px;padding:0 16px;
            border-radius:10px;border:1px solid var(--line);background:var(--paper);color:var(--ink);font:inherit;font-size:12.5px;font-weight:800;cursor:pointer;flex:none;
            transition:background .18s,transform .12s,box-shadow .18s,opacity .18s;
        }
        .nav-btn:active:not(:disabled){transform:scale(.96)}
        .nav-btn:disabled{opacity:.4;cursor:not-allowed}
        .nav-btn.primary{background:var(--brand);border-color:var(--brand);color:#fff;box-shadow:0 6px 14px rgba(21,94,239,.24)}
        .nav-btn.primary:hover:not(:disabled){background:var(--brand-dark)}
        .nav-btn.success{background:var(--green);border-color:var(--green);color:#fff;box-shadow:0 6px 14px rgba(8,116,67,.22)}

        /* Laci daftar soal dan info pelaksanaan */
        .drawer-backdrop{
            position:fixed;inset:0;background:rgba(15,23,42,.45);backdrop-filter:blur(4px);
            z-index:90;opacity:0;visibility:hidden;pointer-events:none;transition:opacity .25s ease,visibility .25s;
        }
        .drawer-backdrop.is-open{opacity:1;visibility:visible;pointer-events:auto;transition:opacity .25s ease}

        .drawer-panel{
            position:fixed;top:0;right:0;bottom:0;width:min(400px,88vw);background:var(--paper);
            z-index:95;box-shadow:-12px 0 35px rgba(15,23,42,.15);display:flex;flex-direction:column;
            transform:translateX(100%);transition:transform .3s cubic-bezier(.2,.8,.2,1);padding:16px;gap:12px;
        }
        .drawer-backdrop.is-open .drawer-panel{transform:translateX(0)}
        .drawer-header{
            display:flex;align-items:center;justify-content:space-between;padding-bottom:12px;border-bottom:1px solid var(--line);
        }
        .drawer-header h3{font-size:14px;font-weight:800}
        .btn-drawer-close{
            width:32px;height:32px;border-radius:8px;border:1px solid var(--line);background:transparent;
            display:grid;place-items:center;color:var(--muted);cursor:pointer;
        }
        .drawer-body{
            flex:1;min-height:0;overflow-y:auto;overscroll-behavior:contain;scrollbar-width:thin;display:flex;flex-direction:column;gap:12px;
        }

        /* ===== ONBOARDING WELCOME OVERLAY (3 DETIK / INTERAKTIF) ===== */
        .welcome-overlay{
            position:fixed;inset:0;z-index:999;
            background:radial-gradient(120% 120% at 50% 20%, #f0f7ff 0%, #e8f1fd 45%, #dce8fa 100%);
            display:flex;align-items:center;justify-content:center;padding:20px;
            opacity:1;visibility:visible;
            transition:opacity .65s cubic-bezier(.4,0,.2,1), visibility .65s ease, transform .65s cubic-bezier(.4,0,.2,1);
        }
        .welcome-overlay.is-hidden{
            opacity:0;visibility:hidden;pointer-events:none;transform:scale(1.03);
        }
        .welcome-card{
            width:min(580px, 100%);background:rgba(255,255,255,.94);
            backdrop-filter:blur(20px);border:1px solid rgba(255,255,255,.8);
            border-radius:28px;box-shadow:0 25px 60px -15px rgba(21,94,239,.18), 0 0 0 1px rgba(21,94,239,.08);
            padding:32px 36px;display:flex;flex-direction:column;gap:20px;position:relative;overflow:hidden;
            animation:welcomePop .6s cubic-bezier(.16, 1, 0.3, 1) both;
        }
        @keyframes welcomePop{
            0%{opacity:0;transform:scale(.92) translateY(24px)}
            100%{opacity:1;transform:scale(1) translateY(0)}
        }
        .welcome-card::before{
            content:"";position:absolute;top:0;left:0;right:0;height:5px;
            background:linear-gradient(90deg, #155eef, #06b6d4, #10b981);
        }
        .welcome-top{
            display:flex;align-items:center;gap:16px;
        }
        .welcome-avatar-wrap{
            position:relative;flex:none;
        }
        .welcome-illustration{
            width:64px;height:64px;border-radius:20px;
            background:linear-gradient(135deg, #2563eb, #1d4ed8);
            color:#fff;display:grid;place-items:center;
            box-shadow:0 10px 25px -4px rgba(37,99,235,.4);
            animation:floatIcon 3s ease-in-out infinite;
        }
        @keyframes floatIcon{
            0%,100%{transform:translateY(0)}
            50%{transform:translateY(-5px)}
        }
        .welcome-pulse{
            position:absolute;inset:-4px;border-radius:24px;border:2px solid rgba(37,99,235,.25);
            animation:pulseRing 2.2s ease-out infinite;
        }
        @keyframes pulseRing{
            0%{transform:scale(.95);opacity:1}
            100%{transform:scale(1.22);opacity:0}
        }
        .welcome-heading{min-width:0;flex:1}
        .welcome-badge-pill{
            display:inline-flex;align-items:center;gap:6px;padding:3px 10px;border-radius:999px;
            background:var(--brand-soft);color:var(--brand);font-size:11.5px;font-weight:800;letter-spacing:.02em;margin-bottom:6px;
        }
        .welcome-heading h2{
            font-size:22px;font-weight:850;color:#0b1d3a;letter-spacing:-.025em;line-height:1.2;
        }
        .welcome-heading p{
            font-size:12.5px;color:var(--muted);margin-top:3px;
        }
        .welcome-info-box{
            background:linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
            border:1.5px solid #e2e8f0;border-radius:18px;padding:18px 20px;display:flex;flex-direction:column;gap:12px;
        }
        .welcome-info-title{
            display:flex;align-items:flex-start;justify-content:space-between;gap:12px;
        }
        .welcome-info-title strong{
            font-size:16px;font-weight:850;color:#0f172a;line-height:1.3;letter-spacing:-.015em;
        }
        .welcome-desc-text{
            font-size:12px;color:#475569;line-height:1.45;
        }
        .welcome-meta-grid{
            display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 14px;
            padding-top:12px;border-top:1px dashed #cbd5e1;
        }
        .welcome-meta-cell{
            display:flex;align-items:center;gap:8px;font-size:11.5px;color:#475569;min-width:0;
        }
        .welcome-meta-cell svg{
            width:15px;height:15px;color:var(--brand);flex:none;stroke-width:2.2;
        }
        .welcome-meta-cell span{
            white-space:nowrap;overflow:hidden;text-overflow:ellipsis;
        }
        .welcome-meta-cell b{
            color:#0f172a;font-weight:750;
        }
        .welcome-action-bar{
            display:flex;align-items:center;justify-content:space-between;gap:14px;margin-top:2px;
        }
        .welcome-timer-wrap{
            display:flex;align-items:center;gap:9px;font-size:12px;color:var(--muted);font-weight:650;
        }
        .welcome-countdown-circle{
            width:32px;height:32px;border-radius:50%;background:var(--brand-soft);color:var(--brand);
            display:grid;place-items:center;font-weight:850;font-size:13px;border:2px solid var(--brand);
        }
        .btn-welcome-enter{
            display:inline-flex;align-items:center;gap:8px;padding:10px 22px;border-radius:12px;
            background:var(--brand);color:#fff;border:0;font:inherit;font-size:13px;font-weight:800;
            cursor:pointer;box-shadow:0 8px 18px rgba(21,94,239,.26);
            transition:transform .15s, background .15s, box-shadow .15s;
        }
        .btn-welcome-enter:hover{
            background:var(--brand-dark);transform:translateY(-1px);box-shadow:0 12px 24px rgba(21,94,239,.32);
        }
        .btn-welcome-enter:active{transform:scale(.97)}
        .welcome-progress-track{
            position:absolute;bottom:0;left:0;right:0;height:4px;background:#e2e8f0;
        }
        .welcome-progress-fill{
            height:100%;width:100%;background:linear-gradient(90deg, #155eef, #06b6d4);
            transform-origin:left center;
            animation:welcomeTimer 3s linear forwards;
        }
        @keyframes welcomeTimer{
            from{transform:scaleX(1)}
            to{transform:scaleX(0)}
        }
        @media(max-width:640px){
            .welcome-card{padding:22px 20px;border-radius:20px;gap:16px}
            .welcome-meta-grid{grid-template-columns:1fr}
            .welcome-illustration{width:52px;height:52px;border-radius:16px}
            .welcome-heading h2{font-size:18px}
            .welcome-top{gap:12px}
            .btn-welcome-enter{padding:9px 16px;font-size:12px}
        }

        :root[data-theme="dark"] .welcome-overlay{
            background:radial-gradient(120% 120% at 50% 20%, #0d182b 0%, #08101d 50%, #030712 100%);
        }
        :root[data-theme="dark"] .welcome-card{
            background:rgba(15,23,42,.92);border-color:rgba(255,255,255,.1);box-shadow:0 25px 60px -15px rgba(0,0,0,.6);
        }
        :root[data-theme="dark"] .welcome-heading h2,
        :root[data-theme="dark"] .welcome-info-title strong,
        :root[data-theme="dark"] .welcome-meta-cell b{
            color:#f8fafc;
        }
        :root[data-theme="dark"] .welcome-info-box{
            background:rgba(30,41,59,.6);border-color:#334155;
        }
        :root[data-theme="dark"] .welcome-desc-text,
        :root[data-theme="dark"] .welcome-meta-cell{
            color:#94a3b8;
        }

        /* Desktop: satu kolom lega di tengah, tanpa kartu di sekeliling soal */
        @media(min-width:1024px){
            .shell{padding:12px 20px 20px}
            .page{background:transparent;border:0;box-shadow:none;border-radius:0;padding:clamp(24px,7vh,72px) 24px 24px;gap:28px}
            .page[data-kind="identity"]{padding-block:14px 8px;gap:16px}
            .page[data-kind="question"] .section-head{border-bottom:0;padding-bottom:0;margin-bottom:0}
            .single-question-wrap{gap:24px}
            .question-title{font-size:20px;letter-spacing:-.01em;gap:14px}
            .choice-list{gap:10px}
            .choice-item{padding:15px 18px;font-size:15px}
            .pager{padding:14px 24px 0;background:transparent;border:0;border-radius:0;box-shadow:none;gap:12px}
            .nav-btn{min-height:42px}
        }
        @media(max-width:1023px){
            .btn-menu-label{display:none}
            .shell{padding:8px 10px;gap:8px}
            .stage{flex:1;min-height:0}
            .page{padding:18px 16px;border-radius:14px}
            .single-question-wrap{gap:14px}
            .question-title{font-size:15px}
            .nav-btn .lbl{display:none}
            .nav-btn{padding:0 12px}
        }
        @media(max-width:640px){
            .form-grid,.issue-toggle-grid{grid-template-columns:1fr}
            .page{padding:16px 14px}
        }
        @media (prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important;scroll-behavior:auto!important}}

        :root[data-theme="dark"]{
            color-scheme:dark;--ink:#e6edf7;--muted:#9fb0c7;--line:#283548;
            --paper:#141d2b;--canvas:#0b1320;--brand:#6ca0ff;--brand-dark:#8fb6ff;--brand-soft:#1b2d48;
            --green:#5dd39e;--green-soft:#133529;--amber:#f7b267;--amber-soft:#2d2114;
            --danger:#fda29b;--danger-soft:#381a1e;
        }
        :root[data-theme="dark"] .topbar{background:rgba(16,25,39,.95)}
    </style>
</head>
<body>
{{-- ONBOARDING WELCOME OVERLAY (3 DETIK / INTERAKTIF) --}}
@if($previewQuestionId !== null)
    {{-- Pratinjau di editor template: navigasi hanya ada bila cakupannya lebih dari satu pertanyaan. --}}
    <style>
        @if($previewScope !== 'all') #btnToggleDrawer{display:none} @endif
        @if($previewScope === 'question') .pager .bar,.pager-row:not(.preview-actions){display:none} @endif
        .preview-actions{justify-content:space-between}
        .preview-result{font-size:12.5px;font-weight:700;color:var(--green)}
        .preview-result:empty{display:none}
    </style>
@endif
@if($previewQuestionId === null)
<div class="welcome-overlay" id="welcomeOverlay" role="dialog" aria-modal="true" aria-label="Selamat Datang di Kuesioner">
    <div class="welcome-card">
        <div class="welcome-top">
            <div class="welcome-avatar-wrap">
                <div class="welcome-illustration">
                    <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="16" y1="13" x2="8" y2="13"/>
                        <line x1="16" y1="17" x2="8" y2="17"/>
                        <polyline points="10 9 9 9 8 9"/>
                    </svg>
                </div>
                <div class="welcome-pulse"></div>
            </div>
            <div class="welcome-heading">
                <span class="welcome-badge-pill">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    Kuesioner {{ $audienceLabel }}
                </span>
                <h2>Selamat Datang, {{ $user?->name ?: 'Responden' }}! 👋</h2>
                <p>Terima kasih atas partisipasi Anda dalam evaluasi mutu uji kompetensi.</p>
            </div>
        </div>

        <div class="welcome-info-box">
            <div class="welcome-info-title">
                <strong>{{ $program->name }}</strong>
                <span class="pill {{ $program->isOnline() ? 'amber' : 'green' }}" style="flex:none">
                    {{ $program->tukLabel() }}
                </span>
            </div>
            <p class="welcome-desc-text">
                {{ $form?->name ?: 'Template UjiKom Level 1 Peserta Onsite · Kuesioner Uji Kompetensi' }}
                @if($program->examSchemeLabel())
                    · {{ $program->examSchemeLabel() }}
                @endif
            </p>
            <div class="welcome-meta-grid">
                <div class="welcome-meta-cell">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/></svg>
                    <span>Lokasi: <b>{{ $lockedLocation }}</b></span>
                </div>
                <div class="welcome-meta-cell">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <span>Batas: <b>{{ $program->questionnaire_closes_at?->isPast() ? 'Pengisian susulan' : ($program->questionnaire_closes_at?->translatedFormat('d M Y, H:i') ?: 'Selama status Open') }}</b></span>
                </div>
                <div class="welcome-meta-cell">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <span>Akun: <b>{{ $lockedEmail ?: 'Terautentikasi' }}</b></span>
                </div>
                <div class="welcome-meta-cell">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    <span>Sistem: <b>Data Terverifikasi</b></span>
                </div>
            </div>
        </div>

        <div class="welcome-action-bar">
            <div class="welcome-timer-wrap">
                <div class="welcome-countdown-circle" id="welcomeCountdown">3</div>
                <span>Masuk otomatis dalam 3 detik…</span>
            </div>
            <button type="button" class="btn-welcome-enter" id="btnWelcomeEnter">
                <span>Mulai Sekarang</span>
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m9 18 6-6-6-6"/></svg>
            </button>
        </div>

        <div class="welcome-progress-track">
            <div class="welcome-progress-fill"></div>
        </div>
    </div>
</div>

@endif

@if($isDemo)
    <div class="demo-bar" role="status">
        <div class="demo-bar-inner">
            <span>
                <strong>MODE DEMO</strong> — jawaban hanya divalidasi, <b>tidak disimpan</b> dan tidak masuk laporan.
                <span class="demo-meta">
                    {{ $demoInfo['version_label'] ?? '' }}
                    @if($demoInfo['uses_sample_program'] ?? false)
                        · memakai contoh data pelaksanaan ({{ $program->tukLabel() }})
                    @endif
                </span>
            </span>
            <span class="demo-bar-actions">
                @if(filled($demoInfo['alternate_mode_url'] ?? null))
                    <a href="{{ $demoInfo['alternate_mode_url'] }}">Coba {{ $demoInfo['alternate_mode_label'] }}</a>
                @endif
                <a href="{{ request()->fullUrl() }}">Ulangi dari awal</a>
                <a href="{{ $portalUrl }}">Keluar demo</a>
            </span>
        </div>
    </div>
@endif

<header class="topbar">
    <div class="topbar-inner">
        <a href="{{ route('home') }}" class="brand">
            <span class="brand-mark">LKPP</span>
            <span class="brand-copy">
                <strong>Kuesioner Uji Kompetensi</strong>
                <span>{{ $program->name }}</span>
            </span>
        </a>
        <div class="topbar-actions">
            <button type="button" class="btn-topbar" id="btnToggleDrawer" aria-label="Daftar soal & info" aria-haspopup="dialog" aria-expanded="false" aria-controls="drawerPanel">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/></svg>
                <span class="btn-menu-label">Daftar soal & info</span>
                <b class="btn-menu-progress" id="menuProgressLabel">0%</b>
            </button>
            <a href="{{ $portalUrl }}" class="btn-topbar">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                <span>@if($isDemo)<span class="demo-label">Template</span><span class="framed-label">Portal</span>@else Portal @endif</span>
            </a>
        </div>
    </div>
</header>

<main class="shell">
    <section class="stage">
        <div class="stage-notes">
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
        </div>

        <form id="surveyForm" method="post" action="{{ $submitAction }}" enctype="multipart/form-data" novalidate>
            @csrf
            <input type="hidden" name="audience" value="{{ $audience }}">

            <div class="pages" id="pages">
                {{-- HALAMAN 1: TEMPLATE ATRIBUT MELEKAT & IDENTITAS RESPONDEN --}}
                <section class="page" data-page data-kind="identity" data-group-key="identitas" data-group-title="Identitas Responden" data-label="Identitas & Data Responden">
                    <div class="section-head">
                        <span class="section-step">Data awal</span>
                        <h2>Identitas & Informasi Pelaksanaan</h2>
                        @if(filled($form?->description))
                            <div class="form-intro">{!! $form->description !!}</div>
                        @endif
                        @if($lockedIdentity !== [])
                            <p>Data pelaksanaan dan identitas Anda terisi otomatis dari database LKPP. Cukup periksa, lalu lanjutkan.</p>
                            <p>Ada data diri yang tidak sesuai? Ubah email, NIK, nama lengkap, tipe pegawai, tempat lahir, tanggal lahir, atau nomor handphone di <a href="{{ config('services.lkpp.profile_url') }}" target="_blank" rel="noopener">Profil Katalog Layanan LKPP</a>. Perubahannya tampil di sini setelah data disinkronkan.</p>
                        @else
                            <p>Data pelaksanaan, tanggal, lokasi, dan email terkunci otomatis sesuai akun Anda.</p>
                        @endif
                    </div>

                    <div class="form-grid">
                        <div class="field">
                            <label class="field-label" for="respondent_email_display">
                                <span>Alamat Email</span>
                                <span class="lock-tag">
                                    <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                    Terkunci
                                </span>
                            </label>
                            <input class="input locked" id="respondent_email_display" type="email" value="{{ $lockedEmail }}" readonly tabindex="-1">
                            <input type="hidden" name="respondent_email" value="{{ $lockedEmail }}">
                        </div>

                        <div class="field">
                            <label class="field-label" for="assessment_date_display">
                                <span>Tanggal Pelaksanaan Ujian</span>
                                <span class="lock-tag">
                                    <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                    Terkunci
                                </span>
                            </label>
                            <input class="input locked" id="assessment_date_display" type="text" value="{{ $lockedDateFormatted }}" readonly tabindex="-1">
                            <input type="hidden" name="assessment_date" value="{{ $lockedDate }}">
                        </div>

                        <div class="field">
                            <label class="field-label" for="execution_label_display">
                                <span>{{ $program->isOnline() ? 'Data Pelaksanaan Ujian' : 'Pelaksana Uji Kompetensi' }}</span>
                                <span class="lock-tag">
                                    <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                    Terkunci
                                </span>
                            </label>
                            <input class="input locked" id="execution_label_display" type="text" value="{{ $lockedExecutionLabel }}" readonly tabindex="-1">
                            <input type="hidden" name="execution_label" value="{{ $lockedExecutionLabel }}">
                        </div>

                        <div class="field">
                            <label class="field-label" for="location_display">
                                <span>Lokasi Pelaksanaan / TUK</span>
                                <span class="lock-tag">
                                    <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                    Terkunci
                                </span>
                            </label>
                            <input class="input locked" id="location_display" type="text" value="{{ $lockedLocation }}" readonly tabindex="-1">
                            <input type="hidden" name="location" value="{{ $lockedLocation }}">
                        </div>

                        @isset($lockedIdentity['respondent_name'])
                            <x-survey.locked-field name="respondent_name" label="Nama Lengkap" :value="$lockedIdentity['respondent_name']" />
                        @else
                            <div class="field">
                                <label class="field-label" for="respondent_name">
                                    <span>Nama Lengkap <span class="req">*</span></span>
                                </label>
                                <input class="input" id="respondent_name" name="respondent_name" value="{{ old('respondent_name', $user?->name) }}" required>
                            </div>
                        @endisset

                        @if($audience === 'peserta')
                            @isset($lockedIdentity['identity_number'])
                                <x-survey.locked-field name="identity_number" label="NIK / NIP" :value="$lockedIdentity['identity_number']" />
                            @else
                                <div class="field">
                                    <label class="field-label" for="identity_number"><span>NIK / NIP</span></label>
                                    <input class="input" id="identity_number" name="identity_number" value="{{ old('identity_number', $user?->identity_number) }}" placeholder="Masukkan NIK atau NIP Anda">
                                </div>
                            @endisset

                            @isset($lockedIdentity['institution'])
                                <x-survey.locked-field name="institution" label="Asal Instansi" :value="$lockedIdentity['institution']" />
                            @else
                                <div class="field">
                                    <label class="field-label" for="institution"><span>Asal Instansi <span class="req">*</span></span></label>
                                    <input class="input" id="institution" name="institution" value="{{ old('institution', $user?->institution) }}" placeholder="Contoh: Kementerian / Pemerintah Daerah / Instansi" required>
                                </div>
                            @endisset

                            <div class="field">
                                <label class="field-label" for="main_proctor_name">
                                    <span>{{ $program->isOnline() ? 'Pengawas Ujian / BreakoutRoom' : 'Nama Pengawas Ujian' }} @if(count($proctorOptions) > 1)<span class="req">*</span>@endif</span>
                                    @if(count($proctorOptions) === 1)
                                        <span class="lock-tag">
                                            <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                            Terkunci
                                        </span>
                                    @endif
                                </label>
                                @if(count($proctorOptions) === 1)
                                    <input class="input locked" id="main_proctor_name" name="main_proctor_name" value="{{ $proctorOptions[0] }}" readonly tabindex="-1">
                                @elseif($proctorOptions !== [])
                                    <select class="select" id="main_proctor_name" name="main_proctor_name" required>
                                        <option value="">— Pilih pengawas ujian —</option>
                                        @foreach($proctorOptions as $proctorName)
                                            <option value="{{ $proctorName }}" @selected($defaultProctor === $proctorName)>{{ $proctorName }}</option>
                                        @endforeach
                                    </select>
                                @elseif(! $program->exists)
                                    <input class="input" id="main_proctor_name" name="main_proctor_name" value="{{ old('main_proctor_name') }}" maxlength="191" placeholder="Tulis namanya bila Anda tahu">
                                @else
                                    <select class="select" id="main_proctor_name" disabled>
                                        <option value="">— Ditentukan oleh Pengelola —</option>
                                    </select>
                                @endif
                            </div>

                            @isset($lockedIdentity['age_group'])
                                <x-survey.locked-field name="age_group" label="Kelompok Usia" :value="$lockedIdentity['age_group']" />
                            @else
                                <div class="field">
                                    <label class="field-label" for="age_group"><span>Kelompok Usia</span></label>
                                    <select class="select" id="age_group" name="age_group">
                                        <option value="">— Pilih kelompok usia —</option>
                                        @foreach(['< 20 Tahun', '21 - 30 Tahun', '31 - 40 Tahun', '41 - 50 Tahun', '> 50 Tahun'] as $ageOpt)
                                            <option value="{{ $ageOpt }}" @selected(old('age_group', $user?->ageGroup()) === $ageOpt)>{{ $ageOpt }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endisset

                            @isset($lockedIdentity['occupation'])
                                <x-survey.locked-field name="occupation" label="Pekerjaan" :value="$lockedIdentity['occupation']" />
                            @else
                                <div class="field">
                                    <label class="field-label" for="occupation"><span>Pekerjaan</span></label>
                                    <select class="select" id="occupation" name="occupation">
                                        <option value="">— Pilih pekerjaan —</option>
                                        @foreach(['PNS', 'PPPK', 'TNI / Polri', 'Pegawai BUMN / BUMD', 'Swasta / Lainnya'] as $jobOpt)
                                            <option value="{{ $jobOpt }}" @selected(old('occupation') === $jobOpt)>{{ $jobOpt }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endisset

                            @isset($lockedIdentity['education'])
                                <x-survey.locked-field class="full" name="education" label="Pendidikan Terakhir" :value="$lockedIdentity['education']" />
                            @else
                                <div class="field full">
                                    <label class="field-label" for="education"><span>Pendidikan Terakhir</span></label>
                                    <select class="select" id="education" name="education">
                                        <option value="">— Pilih pendidikan terakhir —</option>
                                        @foreach(['SMA / Sederajat', 'D1 / D2 / D3', 'D4 / S1', 'S2', 'S3'] as $eduOpt)
                                            <option value="{{ $eduOpt }}" @selected(old('education') === $eduOpt)>{{ $eduOpt }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endisset
                        @elseif($audience === 'pengawas')
                            @isset($lockedIdentity['identity_number'])
                                <x-survey.locked-field name="identity_number" label="NIP / Nomor Identitas" :value="$lockedIdentity['identity_number']" />
                            @else
                                <div class="field">
                                    <label class="field-label" for="identity_number"><span>NIP / Nomor Identitas</span></label>
                                    <input class="input" id="identity_number" name="identity_number" value="{{ old('identity_number', $user?->identity_number) }}" placeholder="Masukkan NIP Anda">
                                </div>
                            @endisset

                            @isset($lockedIdentity['institution'])
                                <x-survey.locked-field class="full" name="institution" label="Asal Instansi / Unit Kerja" :value="$lockedIdentity['institution']" />
                            @else
                                <div class="field full">
                                    <label class="field-label" for="institution"><span>Asal Instansi / Unit Kerja</span></label>
                                    <input class="input" id="institution" name="institution" value="{{ old('institution', $user?->institution ?: 'LKPP') }}">
                                </div>
                            @endisset

                            <div class="field full">
                                <div class="attendance-box">
                                    <div>
                                        <strong style="font-size:13px;display:block">Verifikasi Kehadiran Peserta (Cross-Check Evaluasi)</strong>
                                        <span style="font-size:11px;color:var(--muted)">
                                            Peserta Terdaftar: <strong>{{ $program->registered_participants !== null ? $program->registered_participants.' Peserta' : 'Belum ditentukan' }}</strong>@if($isAttendanceLocked) · jumlah hadir mengikuti BAP di PPSDM @endif
                                        </span>
                                    </div>
                                    <div class="form-grid">
                                        <div class="field">
                                            <label class="field-label" for="present_participants"><span>Jumlah Total Peserta yang Hadir</span></label>
                                            @if($isAttendanceLocked)
                                                <input class="input locked" id="present_participants" value="{{ $program->present_participants }}" readonly tabindex="-1">
                                            @else
                                                <input class="input" id="present_participants" type="number" min="0" name="present_participants" value="{{ old('present_participants', $program->present_participants ?? $program->registered_participants) }}" placeholder="Masukkan jumlah hadir aktual">
                                            @endif
                                        </div>
                                        <div class="field">
                                            <label class="field-label" for="is_attendance_matched"><span>Apakah Hadir Sesuai Daftar Hadir?</span></label>
                                            @if($isAttendanceLocked)
                                                <input class="input locked" id="is_attendance_matched" value="{{ $program->is_attendance_matched ? 'Ya, Sesuai' : 'Tidak (Ada Selisih)' }}" readonly tabindex="-1">
                                            @else
                                                <select class="select" id="is_attendance_matched" name="is_attendance_matched">
                                                    <option value="1" @selected((string) old('is_attendance_matched', '1') === '1')>Ya, Sesuai</option>
                                                    <option value="0" @selected((string) old('is_attendance_matched') === '0')>Tidak (Ada Selisih)</option>
                                                </select>
                                            @endif
                                        </div>
                                        <div class="field full">
                                            <label class="field-label" for="attendance_notes"><span>Catatan Kehadiran (Opsional)</span></label>
                                            <input class="input" id="attendance_notes" name="attendance_notes" value="{{ old('attendance_notes', $program->attendance_notes) }}" placeholder="Contoh: 2 peserta izin sakit">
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
                                    <span>Nama Pengawas Ujian @if(count($proctorOptions) > 1)<span class="req">*</span>@endif</span>
                                    @if(count($proctorOptions) === 1)
                                        <span class="lock-tag">
                                            <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                            Terkunci
                                        </span>
                                    @endif
                                </label>
                                @if(count($proctorOptions) === 1)
                                    <input class="input locked" id="main_proctor_name" name="main_proctor_name" value="{{ $proctorOptions[0] }}" readonly tabindex="-1">
                                @elseif($proctorOptions !== [])
                                    <select class="select" id="main_proctor_name" name="main_proctor_name" required>
                                        <option value="">— Pilih pengawas ujian —</option>
                                        @foreach($proctorOptions as $proctorName)
                                            <option value="{{ $proctorName }}" @selected($defaultProctor === $proctorName)>{{ $proctorName }}</option>
                                        @endforeach
                                    </select>
                                @elseif(! $program->exists)
                                    <input class="input" id="main_proctor_name" name="main_proctor_name" value="{{ old('main_proctor_name') }}" maxlength="191" placeholder="Tulis namanya bila Anda tahu">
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
                        @else
                            @isset($lockedIdentity['institution'])
                                <x-survey.locked-field name="institution" label="Asal Instansi / Unit Kerja" :value="$lockedIdentity['institution']" />
                            @else
                                <div class="field">
                                    <label class="field-label" for="institution"><span>Asal Instansi / Unit Kerja</span></label>
                                    <input class="input" id="institution" name="institution" value="{{ old('institution', $user?->institution) }}">
                                </div>
                            @endisset
                        @endif
                    </div>
                </section>

                {{-- HALAMAN PERTANYAAN: 1 PERTANYAAN PER HALAMAN AGAR FOKUS --}}
                @php
                    $questionCounter = 1;
                    $questionConditions = \App\Support\ConditionalQuestion::conditions($sections->flatMap(fn ($section) => $section->questions->where('is_active', true))->values());
                @endphp
                @foreach($sections as $sectionIndex => $section)
                    @php
                        $activeQuestions = $section->questions->where('is_active', true)->sortBy('sort_order')->values();
                        $sectionKey = 'section_'.$sectionIndex;
                        $sectionTitle = $section->title ?: 'Bagian '.($sectionIndex + 1);
                    @endphp
                    @foreach($activeQuestions as $qInSec => $question)
                        @php
                            $qId = $question->id;
                            $qName = "answers[{$qId}]";
                            $oldVal = old("answers.{$qId}");
                            $config = (array) ($question->config ?? []);
                            $noteOption = \App\Support\ChoiceNote::triggerOption($question);
                            if (in_array($question->type, ['radio', 'select'], true) && is_array($oldVal)) {
                                $oldVal = null; // Formulir lama yang masih terbuka mengirim kotak centang.
                            }
                            $answerPlaceholder = filled($config['placeholder'] ?? null) ? (string) $config['placeholder'] : null;
                            $allowOther = \App\Support\OtherChoiceAnswer::isEnabled((string) $question->type, $config);
                            $otherLabel = \App\Support\OtherChoiceAnswer::label($config);
                            $otherOld = old("answers_other.{$qId}");
                            $otherChosen = \App\Support\OtherChoiceAnswer::isSelected($oldVal);
                            $otherPlaceholder = filled($config['other_placeholder'] ?? null) ? (string) $config['other_placeholder'] : \App\Support\OtherChoiceAnswer::DEFAULT_PLACEHOLDER;
                            $qTitleText = trim(strip_tags((string) $question->label));
                            $currentQNo = $questionCounter++;
                        @endphp
                        <section class="page" data-page data-kind="question"
                            data-group-key="{{ $sectionKey }}"
                            data-group-title="{{ $sectionTitle }}"
                            data-section-number="{{ $sectionIndex + 1 }}"
                            data-label="{{ \Illuminate\Support\Str::limit($qTitleText, 45) }}"
                            data-number="{{ $currentQNo }}"
                            @isset($questionConditions[$qId])
                                data-show-if-name="answers[{{ $questionConditions[$qId]['question_id'] }}]"
                                data-show-if-value="{{ $questionConditions[$qId]['option_id'] }}"
                            @endisset
                            @if($previewQuestionId === $qId) data-preview-start @endif
                            @if($previewQuestionId !== null) data-question-id="{{ $qId }}" @endif
                            data-required="{{ $question->is_required ? '1' : '0' }}">

                            <div class="section-head">
                                <span class="section-step">Bagian {{ $sectionIndex + 1 }} · {{ $sectionTitle }}</span>
                                @if(filled($section->description))
                                    {{-- Petunjuk tampil di semua soal; bila ditutup, tetap tertutup di soal lain dalam bagian yang sama. --}}
                                    <details class="section-guide" open>
                                        <summary>Petunjuk bagian ini</summary>
                                        <div>{!! $section->description !!}</div>
                                    </details>
                                @endif
                            </div>

                            <div class="single-question-wrap">
                                <div class="question-title">
                                    <span class="q-num">{{ $currentQNo }}</span>
                                    <span>{!! $question->label !!} @if($question->is_required)<span class="req">*</span>@endif</span>
                                </div>

                                @if(filled($question->help_text))
                                    <div class="field-help">{!! $question->help_text !!}</div>
                                @endif

                                @if($question->type === 'textarea')
                                    <textarea class="textarea" name="{{ $qName }}" {{ new \Illuminate\View\ComponentAttributeBag(\App\Support\AnswerRule::inputAttributes((string) $question->type, $config)) }} placeholder="{{ $answerPlaceholder ?? 'Tulis jawaban Anda di sini…' }}" @required($question->is_required)>{{ is_scalar($oldVal) ? $oldVal : '' }}</textarea>
                                @elseif($question->type === 'number')
                                    <input class="input" name="{{ $qName }}" {{ new \Illuminate\View\ComponentAttributeBag(\App\Support\AnswerRule::inputAttributes((string) $question->type, $config)) }} value="{{ is_scalar($oldVal) ? $oldVal : '' }}" placeholder="{{ $answerPlaceholder ?? 'Masukkan angka…' }}" @required($question->is_required)>
                                @elseif($question->type === 'date')
                                    <input class="input" type="date" name="{{ $qName }}" value="{{ is_scalar($oldVal) ? $oldVal : '' }}" @required($question->is_required)>
                                @elseif($question->type === 'time')
                                    <input class="input" type="time" name="{{ $qName }}" value="{{ is_scalar($oldVal) ? $oldVal : '' }}" @required($question->is_required)>
                                @elseif($question->type === 'file')
                                    <input class="input" type="file" name="{{ $qName }}" @required($question->is_required)>
                                @elseif($question->type === 'select')
                                    <select class="select" name="{{ $qName }}" @if($allowOther) data-other-select="{{ $qId }}" @endif @required($question->is_required)>
                                        <option value="">— Pilih jawaban —</option>
                                        @foreach($question->options->where('is_active', true)->sortBy('sort_order') as $option)
                                            <option value="{{ $option->id }}" @selected((string) $oldVal === (string) $option->id || (string) $oldVal === (string) $option->label)>{{ $option->label }}</option>
                                        @endforeach
                                        @if($allowOther)
                                            <option value="{{ \App\Support\OtherChoiceAnswer::VALUE }}" @selected($otherChosen)>{{ $otherLabel }}…</option>
                                        @endif
                                    </select>
                                    @if($allowOther)
                                        <input class="input other-input" type="text" name="answers_other[{{ $qId }}]" value="{{ is_scalar($otherOld) ? $otherOld : '' }}" placeholder="{{ $otherPlaceholder }}" maxlength="{{ \App\Support\OtherChoiceAnswer::MAX_LENGTH }}" aria-label="{{ $otherLabel }}" data-other-input="{{ $qId }}" @required($otherChosen)>
                                    @endif
                                    @if($noteOption)
                                        <x-survey.choice-note :$question :option="$noteOption" :answer="$oldVal" />
                                    @endif
                                @elseif($question->type === 'radio')
                                    <div class="choice-list">
                                        @foreach($question->options->where('is_active', true)->sortBy('sort_order') as $option)
                                            <label class="choice-item">
                                                <input type="radio" name="{{ $qName }}" value="{{ $option->id }}" @checked((string) $oldVal === (string) $option->id || (string) $oldVal === (string) $option->label) @required($question->is_required && $loop->first)>
                                                <span>{{ $option->label }}</span>
                                            </label>
                                            @if($noteOption?->is($option))
                                                <x-survey.choice-note :$question :$option :answer="$oldVal" />
                                            @endif
                                        @endforeach
                                        @if($allowOther)
                                            <div class="choice-item choice-other">
                                                <input type="radio" name="{{ $qName }}" value="{{ \App\Support\OtherChoiceAnswer::VALUE }}" id="other-toggle-{{ $qId }}" data-other-toggle="{{ $qId }}" @checked($otherChosen)>
                                                <label for="other-toggle-{{ $qId }}">{{ $otherLabel }}:</label>
                                                <input class="input other-input" type="text" name="answers_other[{{ $qId }}]" value="{{ is_scalar($otherOld) ? $otherOld : '' }}" placeholder="{{ $otherPlaceholder }}" maxlength="{{ \App\Support\OtherChoiceAnswer::MAX_LENGTH }}" aria-label="{{ $otherLabel }}" data-other-input="{{ $qId }}" @required($otherChosen)>
                                            </div>
                                        @endif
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
                                        @if($allowOther)
                                            <div class="choice-item choice-other">
                                                <input type="checkbox" name="{{ $qName }}[]" value="{{ \App\Support\OtherChoiceAnswer::VALUE }}" id="other-toggle-{{ $qId }}" data-other-toggle="{{ $qId }}" @checked($otherChosen)>
                                                <label for="other-toggle-{{ $qId }}">{{ $otherLabel }}:</label>
                                                <input class="input other-input" type="text" name="answers_other[{{ $qId }}]" value="{{ is_scalar($otherOld) ? $otherOld : '' }}" placeholder="{{ $otherPlaceholder }}" maxlength="{{ \App\Support\OtherChoiceAnswer::MAX_LENGTH }}" aria-label="{{ $otherLabel }}" data-other-input="{{ $qId }}" @required($otherChosen)>
                                            </div>
                                        @endif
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
                                    <input class="input" name="{{ $qName }}" {{ new \Illuminate\View\ComponentAttributeBag(\App\Support\AnswerRule::inputAttributes((string) $question->type, $config)) }} value="{{ is_scalar($oldVal) ? $oldVal : '' }}" placeholder="{{ $answerPlaceholder ?? 'Ketik jawaban Anda…' }}" @required($question->is_required)>
                                @endif
                                @if($answerHint = \App\Support\AnswerRule::hint((string) $question->type, $config))
                                    <div class="field-help">{{ $answerHint }}</div>
                                @endif
                                <div class="q-error" @if($answerHint) data-rule-error="Jawaban belum sesuai. {{ $answerHint }}" @endif>Pertanyaan ini wajib diisi dengan benar sebelum melanjutkan.</div>
                            </div>
                        </section>
                    @endforeach
                @endforeach

                {{-- HALAMAN AKHIR: LAPORAN KENDALA PELAKSANAAN --}}
                <section class="page" data-page data-kind="issue" data-group-key="kendala" data-group-title="Catatan Kendala" data-label="Catatan & Laporan Kendala">
                    <div class="section-head">
                        <span class="section-step">Bagian Akhir · Catatan Kendala</span>
                        <h2>Laporan Kendala Pelaksanaan Ujian</h2>
                        <p>Informasikan apabila terdapat kendala teknis maupun non-teknis selama pelaksanaan ujian.</p>
                    </div>

                    <div class="single-question-wrap">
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
                            @if($program->isOnline())
                                <div class="field">
                                    <label class="field-label" for="issue_handler_name">
                                        <span>Siapa Tim / Petugas yang Menangani Kendala? <span class="req">*</span></span>
                                    </label>
                                    <select class="select" id="issue_handler_name" name="issue_handler_name" @disabled($hasIssueOld !== '1') @required($hasIssueOld === '1')>
                                        <option value="">— Pilih yang menangani —</option>
                                        @foreach($issueHandlerGroups as $groupLabel => $handlerNames)
                                            <optgroup label="{{ $groupLabel }}">
                                                @foreach($handlerNames as $handlerName)
                                                    <option value="{{ $handlerName }}" @selected($handlerOld === $handlerName)>{{ $handlerName }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                        <option value="{{ $otherHandler }}" @selected($handlerOld === $otherHandler)>Lainnya, saya tulis namanya</option>
                                        <option value="{{ $unknownHandler }}" @selected($handlerOld === $unknownHandler)>Belum ditangani / tidak tahu namanya</option>
                                    </select>
                                    <input class="input" id="issue_handler_other" name="issue_handler_other" value="{{ old('issue_handler_other') }}" maxlength="191" placeholder="Nama petugas atau tim yang menangani" aria-label="Nama petugas atau tim yang menangani" required @if($hasIssueOld !== '1' || $handlerOld !== $otherHandler) hidden disabled @endif>
                                </div>
                            @endif
                            <div class="field">
                                <label class="field-label" for="issue_description">
                                    <span>Detail Kendala yang Dialami <span class="req">*</span></span>
                                </label>
                                <textarea class="textarea" id="issue_description" name="issue_description" placeholder="Jelaskan kendala yang terjadi serta bagaimana penanganannya…" @disabled($hasIssueOld !== '1') @required($hasIssueOld === '1')>{{ old('issue_description') }}</textarea>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            {{-- PAGER DI BAWAH (NAVIGASI NEXT, PREV, & INDIKATOR BAGIAN CENTANG) --}}
            <div class="pager" id="pager">
                <div class="pager-top">
                    <b id="pageNow"></b>
                    <span id="pageTotal"></span>
                </div>
                <div class="bar"><i id="pageBar"></i></div>
                <div class="pager-row">
                    <button type="button" class="nav-btn" id="prevBtn" aria-label="Sebelumnya" title="Tombol ←">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m15 18-6-6 6-6"/></svg>
                        <span class="lbl">Sebelumnya</span>
                    </button>
                    {{-- Pagination Per Bagian (Jika bagian selesai -> berubah jadi centang ✓) --}}
                    <div class="nums" id="pageNums" role="tablist" aria-label="Navigasi bagian"></div>
                    <button type="button" class="nav-btn primary" id="nextBtn" title="Tombol → atau Enter">
                        <span class="lbl">Berikutnya</span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m9 18 6-6-6-6"/></svg>
                    </button>
                </div>
                @if($previewQuestionId !== null)
                    <p class="preview-result" id="previewResult" role="status"></p>
                    <div class="pager-row preview-actions" @if($previewScope !== 'question') hidden style="display:none" @endif>
                        <button type="button" class="nav-btn" id="previewReset">Kosongkan</button>
                        <button type="button" class="nav-btn primary" id="previewCheck">Periksa jawaban</button>
                    </div>
                @endif
            </div>
        </form>
    </section>
</main>

{{-- LACI: INFO PELAKSANAAN, PROGRES, DAN DAFTAR SOAL; TERTUTUP SECARA BAWAAN DI SEMUA LAYAR --}}
<div class="drawer-backdrop" id="drawerBackdrop" inert>
    <div class="drawer-panel" id="drawerPanel" role="dialog" aria-modal="true" aria-labelledby="drawerTitle">
        <div class="drawer-header">
            <h3 id="drawerTitle">Daftar soal & info</h3>
            <button type="button" class="btn-drawer-close" id="btnDrawerClose" aria-label="Tutup menu">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="drawer-body">
            <section class="card program-card">
                <div class="pill-row">
                    <span class="pill">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        {{ $audienceLabel }}
                    </span>
                    <span class="pill green">OPEN</span>
                    <span class="pill amber">{{ $program->tukLabel() }}</span>
                </div>
                <h1>{{ $program->name }}</h1>
                <p class="hero-desc">
                    {{ $form?->name ?: 'Kuesioner Evaluasi Uji Kompetensi' }}
                    @if($program->examSchemeLabel())
                        · {{ $program->examSchemeLabel() }}
                    @endif
                </p>
                <div class="meta-mini">
                    <div class="meta-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/></svg>
                        <span><b>{{ $lockedLocation }}</b></span>
                    </div>
                    <div class="meta-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        <span>Batas: <b>{{ $program->questionnaire_closes_at?->isPast() ? 'Pengisian susulan' : ($program->questionnaire_closes_at?->translatedFormat('d M Y, H:i') ?: 'Selama status Open') }}</b></span>
                    </div>
                    <div class="meta-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <span><b>{{ $lockedEmail ?: 'Terautentikasi' }}</b></span>
                    </div>
                </div>
            </section>

            <section class="card progress-card">
                <div class="ring" id="drawerProgressRing" data-label="0%"></div>
                <div class="progress-copy">
                    <strong id="drawerProgressTitle">Mulai mengisi</strong>
                    <span id="drawerProgressSub">0 dari 0 pertanyaan terjawab</span>
                </div>
            </section>

            <nav class="card steps-card" aria-label="Daftar bagian dan soal">
                <div class="steps-title">Langkah Bagian</div>
                <ol class="step-list" id="drawerStepList"></ol>
            </nav>
        </div>
    </div>
</div>

<script>
    (() => {
        try {
            const theme = localStorage.getItem('kuk-theme') || 'system';
            document.documentElement.dataset.theme = theme;
        } catch (_) {}

        /* ===== ONBOARDING WELCOME OVERLAY (3 DETIK AUTO-DISMISS & INTERAKTIF) ===== */
        const welcomeOverlay = document.getElementById('welcomeOverlay');
        const btnWelcomeEnter = document.getElementById('btnWelcomeEnter');
        const welcomeCountdown = document.getElementById('welcomeCountdown');

        let remainingSeconds = 3;
        let countdownTimer = null;
        let overlayDismissed = false;

        const dismissWelcome = () => {
            if (overlayDismissed || !welcomeOverlay) return;
            overlayDismissed = true;
            if (countdownTimer) clearInterval(countdownTimer);
            welcomeOverlay.classList.add('is-hidden');
            setTimeout(() => {
                welcomeOverlay.remove();
            }, 700);
        };

        if (welcomeOverlay) {
            btnWelcomeEnter?.addEventListener('click', dismissWelcome);

            countdownTimer = setInterval(() => {
                remainingSeconds -= 1;
                if (welcomeCountdown) {
                    welcomeCountdown.textContent = Math.max(0, remainingSeconds);
                }
                if (remainingSeconds <= 0) {
                    dismissWelcome();
                }
            }, 1000);
        }

        /* Toggle Kendala */
        const issueRadios = document.querySelectorAll('[data-issue-toggle]');
        const issueContainer = document.getElementById('issueDetailsContainer');
        const issueHandlerSelect = document.getElementById('issue_handler_name');
        const issueHandlerOther = document.getElementById('issue_handler_other');
        const issueDescription = document.getElementById('issue_description');

        const syncIssueVisibility = () => {
            const hasIssue = document.querySelector('[data-issue-toggle]:checked')?.value === '1';
            if (issueContainer) {
                issueContainer.style.display = hasIssue ? 'grid' : 'none';
            }
            if (issueHandlerSelect) {
                issueHandlerSelect.disabled = !hasIssue;
                issueHandlerSelect.required = hasIssue;
                const isOther = hasIssue && issueHandlerSelect.value === @json($otherHandler);
                issueHandlerOther.hidden = !isOther;
                issueHandlerOther.disabled = !isOther;
            }
            if (issueDescription) {
                issueDescription.disabled = !hasIssue;
                issueDescription.required = hasIssue;
            }
        };

        issueRadios.forEach((radio) => radio.addEventListener('change', syncIssueVisibility));
        syncIssueVisibility();
        issueHandlerSelect?.addEventListener('change', () => {
            syncIssueVisibility();
            if (!issueHandlerOther.hidden) issueHandlerOther.focus();
        });

        /* Laci daftar soal dan info */
        const drawerBackdrop = document.getElementById('drawerBackdrop');
        const btnToggleDrawer = document.getElementById('btnToggleDrawer');
        const btnDrawerClose = document.getElementById('btnDrawerClose');
        const drawerStepList = document.getElementById('drawerStepList');
        const menuProgressLabel = document.getElementById('menuProgressLabel');

        const isDrawerOpen = () => drawerBackdrop.classList.contains('is-open');
        const setDrawerOpen = (open) => {
            drawerBackdrop.classList.toggle('is-open', open);
            drawerBackdrop.inert = !open;
            btnToggleDrawer.setAttribute('aria-expanded', String(open));
        };
        const openDrawer = () => {
            setDrawerOpen(true);
            btnDrawerClose.focus({ preventScroll: true });
            const activeGroup = drawerStepList.querySelector('.step-group.is-active');
            if (activeGroup) smoothCenter(drawerBackdrop.querySelector('.drawer-body'), activeGroup, false);
        };
        const closeDrawer = () => {
            setDrawerOpen(false);
            btnToggleDrawer.focus({ preventScroll: true });
        };

        btnToggleDrawer.addEventListener('click', openDrawer);
        btnDrawerClose.addEventListener('click', closeDrawer);
        drawerBackdrop.addEventListener('click', (e) => {
            if (e.target === drawerBackdrop) closeDrawer();
        });
        /* Fokus keyboard tetap di dalam laci selama terbuka. */
        drawerBackdrop.addEventListener('keydown', (e) => {
            if (e.key !== 'Tab') return;
            const buttons = [...drawerBackdrop.querySelectorAll('button')].filter((el) => el.offsetParent !== null);
            const edge = e.shiftKey ? buttons[0] : buttons.at(-1);
            if (document.activeElement === edge) {
                e.preventDefault();
                (e.shiftKey ? buttons.at(-1) : buttons[0]).focus();
            }
        });

        /* ===== WIZARD CONTROLLER: 1 PERTANYAAN 1 HALAMAN ===== */
        const form = document.getElementById('surveyForm');
        const pages = [...document.querySelectorAll('[data-page]')];
        const numsWrap = document.getElementById('pageNums');
        const prevBtn = document.getElementById('prevBtn');
        const nextBtn = document.getElementById('nextBtn');
        const hasServerErrors = @json($errors->any());
        let current = 0;
        let submitting = false;

        /* Pertanyaan bersyarat: hanya tampil bila pertanyaan acuannya dijawab dengan pilihan tertentu.
           Isian halaman yang tidak tampil dinonaktifkan sehingga tidak divalidasi dan tidak terkirim. */
        const isHidden = (page) => page.dataset.hidden === '1';
        const syncConditions = () => {
            pages.filter((page) => page.dataset.showIfName).forEach((page) => {
                const name = CSS.escape(page.dataset.showIfName);
                const source = form.querySelector(`input[name="${name}"]:checked,select[name="${name}"]`);
                const hidden = source?.value !== page.dataset.showIfValue;
                page.dataset.hidden = hidden ? '1' : '0';
                page.querySelectorAll('input,select,textarea').forEach((el) => { el.disabled = hidden; });
                if (!hidden) page.querySelectorAll('[data-choice-note]').forEach((box) => syncChoiceNote(box.dataset.choiceNote));
            });
        };
        const visiblePagesOf = (group) => group.pages.filter((pIdx) => !isHidden(pages[pIdx]));
        const nextVisible = (from, step) => {
            let index = from + step;
            while (pages[index] && isHidden(pages[index])) index += step;
            return index;
        };

        const fieldsOf = (page) => [...page.querySelectorAll('input,select,textarea')]
            .filter((el) => !el.disabled && el.type !== 'hidden' && !el.readOnly);

        /* Pemeriksaan apakah 1 halaman sudah terisi / valid */
        const isPageAnswered = (page) => {
            if (page.dataset.kind === 'identity') {
                return firstInvalid(page) === null;
            }
            if (page.dataset.kind === 'issue') {
                return firstInvalid(page) === null;
            }
            // Question page
            const fields = fieldsOf(page);
            if (fields.length === 0) return true;
            return fields.some((el) => {
                if (el.type === 'radio' || el.type === 'checkbox') return el.checked;
                if (el.type === 'file') return el.files && el.files.length > 0;
                return el.value.trim() !== '';
            });
        };

        /* Soal opsional boleh dilewati; isian yang sudah ditulis tetap harus sesuai aturannya. */
        const canLeave = (page) => firstInvalid(page) === null && (page.dataset.required === '0' || isPageAnswered(page));

        /* Browser hanya memeriksa minlength untuk teks yang diketik langsung, tidak untuk teks yang ditempel. */
        const isTooShort = (el) => el.minLength > 0 && el.value !== '' && el.value.length < el.minLength;

        const invalidIn = (scope) => [...scope.querySelectorAll('input,select,textarea')]
            .filter((el) => !el.disabled && el.willValidate && (!el.checkValidity() || isTooShort(el)));

        const firstInvalid = (page) => invalidIn(page)[0] ?? null;

        /* Bangun struktur Bagian (Groups) */
        const groups = [];
        pages.forEach((page, index) => {
            page.dataset.index = index;
            const gKey = page.dataset.groupKey;
            let group = groups.find((g) => g.key === gKey);
            if (!group) {
                group = {
                    key: gKey,
                    title: page.dataset.groupTitle,
                    pages: []
                };
                groups.push(group);
            }
            group.pages.push(index);
        });

        /* Nomor bagian mengikuti nomor di editor template; data awal dan catatan kendala tidak bernomor. */
        const groupBadge = (group) => pages[group.pages[0]].dataset.sectionNumber ?? '•';

        /* Render Step Groups di Kolom Kiri & Drawer Mobile */
        const buildStepGroups = (container) => {
            if (!container) return;
            container.innerHTML = '';
            groups.forEach((group) => {
                const li = document.createElement('li');
                li.className = 'step-group';
                li.dataset.groupKey = group.key;

                const isQuestions = group.pages.some(pIdx => pages[pIdx].dataset.kind === 'question');
                li.innerHTML = `
                    <button type="button" class="step-head">
                        <span class="step-badge">${groupBadge(group)}</span>
                        <span class="step-head-text">
                            <strong>${group.title}</strong>
                            <small>${isQuestions ? group.pages.length + ' pertanyaan' : 'Formulir'}</small>
                        </span>
                    </button>
                    <div class="step-items"></div>
                `;

                li.querySelector('.step-head').addEventListener('click', () => {
                    const targetFirstPage = visiblePagesOf(group)[0];
                    if (targetFirstPage <= current) {
                        go(targetFirstPage);
                        closeDrawer();
                    } else {
                        if (validateCurrent()) {
                            go(targetFirstPage);
                            closeDrawer();
                        }
                    }
                });

                const itemsWrap = li.querySelector('.step-items');
                if (isQuestions) {
                    group.pages.forEach((pIdx) => {
                        const page = pages[pIdx];
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'step-item';
                        btn.dataset.pageIndex = pIdx;
                        btn.innerHTML = `<span class="dot"></span><span class="txt">${page.dataset.number}. ${page.dataset.label}</span>`;
                        btn.title = page.dataset.label;
                        btn.addEventListener('click', () => {
                            if (pIdx <= current || validateCurrent()) {
                                go(pIdx);
                                closeDrawer();
                            }
                        });
                        itemsWrap.appendChild(btn);
                    });
                } else {
                    itemsWrap.style.display = 'none';
                }
                container.appendChild(li);
            });
        };

        buildStepGroups(drawerStepList);

        /* Petunjuk bagian yang ditutup atau dibuka pengisi berlaku untuk semua soal di bagian itu. */
        groups.forEach((group) => {
            const guides = group.pages.map((pIdx) => pages[pIdx].querySelector('.section-guide')).filter(Boolean);
            guides.forEach((guide) => guide.addEventListener('toggle', () => {
                if (pages[current].contains(guide)) guides.forEach((other) => { other.open = guide.open; });
            }));
        });

        let activeRenderedGroupKey = null;

        /* Render Pager di Bawah: HANYA SOAL PADA BAGIAN AKTIF SAJA
           Format: nomor soal dalam bagian tsb (1, 2, 3...).
           Begitu soal terisi -> Otomatis berubah menjadi centang (✓). */
        const renderSectionPager = (groupKey) => {
            const group = groups.find(g => g.key === groupKey);
            if (!group) return;
            const renderKey = groupKey + ':' + visiblePagesOf(group).join(',');
            if (activeRenderedGroupKey === renderKey) return;
            activeRenderedGroupKey = renderKey;
            numsWrap.innerHTML = '';

            visiblePagesOf(group).forEach((pIdx, idxInGroup) => {
                const page = pages[pIdx];
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'num';
                btn.dataset.pageIndex = pIdx;
                btn.dataset.idxInGroup = idxInGroup + 1;
                btn.title = page.dataset.label || page.dataset.groupTitle;
                btn.innerHTML = `<span class="num-val">${idxInGroup + 1}</span>`;

                btn.addEventListener('click', () => {
                    if (pIdx <= current || validateCurrent()) {
                        go(pIdx);
                    }
                });
                numsWrap.appendChild(btn);
            });
        };

        const smoothCenter = (container, el, horizontal) => {
            if (!container || !el) return;
            const cRect = container.getBoundingClientRect();
            const eRect = el.getBoundingClientRect();
            if (horizontal) {
                container.scrollTo({ left: container.scrollLeft + (eRect.left - cRect.left) - (cRect.width - eRect.width) / 2, behavior: 'smooth' });
            } else {
                container.scrollTo({ top: container.scrollTop + (eRect.top - cRect.top) - (cRect.height - eRect.height) / 2, behavior: 'smooth' });
            }
        };

        /* Update Status & Progress Secara Akurat */
        const refresh = () => {
            const questionPages = pages.filter(p => p.dataset.kind === 'question' && !isHidden(p));
            const totalQuestions = questionPages.length;
            const answeredQuestions = questionPages.filter(isPageAnswered).length;

            const percent = totalQuestions > 0 ? Math.round((answeredQuestions / totalQuestions) * 100) : (isPageAnswered(pages[0]) ? 100 : 0);

            const ring = document.getElementById('drawerProgressRing');
            ring.style.setProperty('--p', percent);
            ring.dataset.label = percent + '%';
            document.getElementById('drawerProgressSub').textContent = `${answeredQuestions} dari ${totalQuestions} pertanyaan terjawab`;
            document.getElementById('drawerProgressTitle').textContent = percent === 100 ? 'Siap dikirim 🎉' : (percent === 0 ? 'Mulai mengisi' : 'Sedang mengisi…');
            menuProgressLabel.textContent = `${percent}%`;

            const activePage = pages[current];
            const activeGroupKey = activePage.dataset.groupKey;
            const currentGroup = groups.find(g => g.key === activeGroupKey);
            const currentGroupPages = visiblePagesOf(currentGroup);
            const questionIdxInGroup = currentGroupPages.indexOf(current) + 1;

            document.getElementById('pageNow').textContent = activePage.dataset.kind === 'question'
                ? `Soal ${questionIdxInGroup} dari ${currentGroupPages.length}`
                : activePage.dataset.groupTitle;
            document.getElementById('pageTotal').textContent = activePage.dataset.sectionNumber
                ? `Bagian ${activePage.dataset.sectionNumber} dari {{ $sections->count() }}`
                : (activePage.dataset.kind === 'identity' ? 'Langkah awal' : 'Langkah akhir');
            document.getElementById('pageBar').style.width = (((current + 1) / pages.length) * 100) + '%';

            // Pastikan tombol pager menampilkan HANYA soal-soal di bagian aktif saat ini
            renderSectionPager(activeGroupKey);

            // Update Tiap Tombol Soal di Pager Bawah:
            // Jika soal aktif -> highlight.
            // Jika soal SUDAH TERISI -> otomatis menjadi CENTANG (✓).
            numsWrap.querySelectorAll('.num').forEach((btn) => {
                const pIdx = Number(btn.dataset.pageIndex);
                const isCur = pIdx === current;
                const isAnswered = isPageAnswered(pages[pIdx]);
                const numValEl = btn.querySelector('.num-val');
                const defaultLabel = btn.dataset.idxInGroup;

                btn.classList.toggle('is-current', isCur);
                btn.classList.toggle('is-answered', isAnswered && !isCur);
                btn.setAttribute('aria-current', isCur ? 'step' : 'false');

                if (isAnswered) {
                    btn.classList.add('is-done');
                    numValEl.innerHTML = `<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>`;
                } else {
                    btn.classList.remove('is-done');
                    numValEl.textContent = defaultLabel;
                }
            });

            // Update status daftar soal di laci
            drawerStepList.querySelectorAll('.step-group').forEach((li) => {
                const gKey = li.dataset.groupKey;
                const group = groups.find(g => g.key === gKey);
                li.hidden = visiblePagesOf(group).length === 0;
                const isActive = group.pages.includes(current);
                const isGroupFullyAnswered = group.pages.every(pIdx => isPageAnswered(pages[pIdx]));

                li.classList.toggle('is-active', isActive);
                li.classList.toggle('is-done', isGroupFullyAnswered);

                const badge = li.querySelector('.step-badge');
                if (isGroupFullyAnswered) {
                    badge.innerHTML = `<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>`;
                } else {
                    badge.textContent = groupBadge(group);
                }

                const items = li.querySelectorAll('.step-item');
                items.forEach((item) => {
                    const pIdx = Number(item.dataset.pageIndex);
                    item.hidden = isHidden(pages[pIdx]);
                    item.classList.toggle('is-current', pIdx === current);
                    item.classList.toggle('is-answered', isPageAnswered(pages[pIdx]));
                });
            });

            prevBtn.disabled = !canStep(-1);
            const isLast = current === pages.length - 1;
            nextBtn.classList.toggle('success', isLast);
            nextBtn.classList.toggle('primary', !isLast);
            nextBtn.innerHTML = isLast
                ? '<span class="lbl">{{ $isDemo ? 'Selesai (Demo)' : 'Kirim Jawaban' }}</span> <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>'
                : '<span class="lbl">Berikutnya</span> <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m9 18 6-6-6-6"/></svg>';
            if (isBrowsing) {
                nextBtn.disabled = !canStep(1);
                previewResult.textContent = nextBtn.disabled ? (previewScope === 'all' ? 'Ini akhir kuesioner.' : 'Ini soal terakhir di bagian ini.') : '';
            }
        };

        /* Cakupan pratinjau di editor template: satu soal, satu bagian, atau seluruh kuesioner. */
        const markedStart = pages.findIndex((page) => 'previewStart' in page.dataset);
        /* Editor menamai bingkainya "soal-{id}" agar halaman yang sama bisa dibuka lagi di soal terakhir yang dilihat. */
        const namedStart = markedStart === -1 ? -1 : pages.findIndex((page) => page.dataset.questionId && window.name === `soal-${page.dataset.questionId}`);
        const previewStart = namedStart === -1 ? markedStart : namedStart;
        const previewScope = previewStart === -1 ? null : @json($previewScope);
        const previewResult = document.getElementById('previewResult');
        const isInScope = (index) => pages[index] !== undefined && (
            previewScope === null || previewScope === 'all' || index === previewStart
            || (previewScope === 'section' && pages[index].dataset.groupKey === pages[previewStart].dataset.groupKey)
        );
        const canStep = (step) => isInScope(nextVisible(current, step));
        let isPreviewReady = false;
        const isBrowsing = previewScope === 'section' || previewScope === 'all';

        const centerActiveNumber = () => {
            setTimeout(() => {
                const activeNum = numsWrap.querySelector('.num.is-current');
                if (activeNum) smoothCenter(numsWrap, activeNum, true);
            }, 180);
        };

        function go(index) {
            if (previewScope !== null && !isInScope(index)) return;
            if (index < 0 || index >= pages.length || (index === current && pages[current].classList.contains('is-active'))) {
                return;
            }
            const direction = index >= current ? 'enter-next' : 'enter-prev';
            pages[current].classList.remove('is-active', 'enter-next', 'enter-prev', 'has-error');
            current = index;
            const page = pages[current];
            page.scrollTop = 0;
            page.classList.add('is-active', direction);
            page.addEventListener('animationend', () => page.classList.remove(direction), { once: true });
            refresh();
            centerActiveNumber();
            if (isBrowsing && isPreviewReady && page.dataset.questionId) {
                window.parent.postMessage({ type: 'kuk-preview-question', question: Number(page.dataset.questionId) }, '*');
            }
        }

        /* Validasi & Error Responsif */
        const flagErrors = (page) => {
            const invalid = firstInvalid(page);
            page.classList.remove('shake');
            void page.offsetWidth;
            page.classList.add('has-error', 'shake');

            const pIdx = Number(page.dataset.index);
            numsWrap.querySelector(`.num[data-page-index="${pIdx}"]`)?.classList.add('is-error');

            const errorBox = page.querySelector('[data-rule-error]');
            if (errorBox) {
                errorBox.dataset.requiredError ??= errorBox.textContent;
                const isBroken = invalid && (invalid.value !== '' || invalid.validity.badInput);
                errorBox.textContent = isBroken ? errorBox.dataset.ruleError : errorBox.dataset.requiredError;
            }

            if (invalid && !['radio', 'checkbox'].includes(invalid.type)) {
                invalid.classList.add('is-invalid');
                setTimeout(() => invalid.focus({ preventScroll: true }), 250);
            }
            if (page.dataset.kind === 'identity') {
                invalid?.reportValidity();
            }
        };

        const validateCurrent = () => {
            if (isBrowsing) return true; // Pratinjau beberapa soal bebas dilihat tanpa mengisi dulu.
            const page = pages[current];
            if (!canLeave(page)) {
                flagErrors(page);
                return false;
            }
            return true;
        };

        const submitForm = () => {
            const badIndex = pages.findIndex((p) => !canLeave(p));
            if (badIndex !== -1) {
                go(badIndex);
                setTimeout(() => flagErrors(pages[badIndex]), 120);
                return;
            }
            submitting = true;
            nextBtn.disabled = true;
            nextBtn.innerHTML = 'Mengirim…';
            form.submit();
        };

        prevBtn.addEventListener('click', () => {
            if (current > 0) go(nextVisible(current, -1));
        });

        /* Pratinjau satu soal: jawaban hanya diperiksa di tempat, tidak berpindah dan tidak dikirim. */
        const checkPreview = () => {
            previewResult.textContent = '';
            if (!validateCurrent()) return;
            previewResult.textContent = isPageAnswered(pages[current]) ? '✓ Jawaban sesuai' : '✓ Boleh dikosongkan';
        };
        if (previewStart !== -1) {
            document.getElementById('previewCheck').addEventListener('click', checkPreview);
            document.getElementById('previewReset').addEventListener('click', () => {
                const page = pages[previewStart];
                form.reset();
                previewResult.textContent = '';
                page.classList.remove('has-error', 'shake');
                page.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
                page.querySelectorAll('[data-other-input]').forEach((input) => syncOtherInput(input.dataset.otherInput));
                page.querySelectorAll('[data-choice-note]').forEach((box) => syncChoiceNote(box.dataset.choiceNote));
                refresh();
            });
        }

        nextBtn.addEventListener('click', () => {
            if (previewScope !== null) {
                if (isBrowsing) go(nextVisible(current, 1));
                else checkPreview();
                return;
            }
            if (current === pages.length - 1) {
                submitForm();
                return;
            }
            if (validateCurrent()) {
                go(nextVisible(current, 1));
            }
        });

        form.addEventListener('submit', (event) => {
            if (previewStart !== -1) {
                event.preventDefault();
            } else if (!submitting) {
                event.preventDefault();
                submitForm();
            }
        });

        /* Aturan jawaban: karakter yang tidak diizinkan tidak bisa diketik, dan dibuang dari teks yang ditempel. */
        const forbidden = { digits: /[^0-9]/g, letters: /[^\p{L}\p{M}\s.,'’\-]/gu, alphanumeric: /[^\p{L}\p{M}\p{N}\s]/gu, integer: /[^0-9\-]/g, decimal: /[^0-9.,\-]/g };
        const isTextRule = (field) => forbidden[field.dataset?.answerFormat] && field.type !== 'number';
        const cleanAnswer = (field) => {
            const clean = (text) => text.replace(forbidden[field.dataset.answerFormat], '');
            if (clean(field.value) === field.value) return;
            const caret = clean(field.value.slice(0, field.selectionStart ?? field.value.length)).length;
            field.value = clean(field.value);
            field.setSelectionRange(caret, caret);
        };
        form.addEventListener('beforeinput', (event) => {
            const rule = forbidden[event.target.dataset?.answerFormat];
            if (rule && event.data && !event.isComposing && event.inputType === 'insertText' && event.data.replace(rule, '') === '') event.preventDefault();
        });
        form.addEventListener('input', (event) => { if (isTextRule(event.target) && !event.isComposing) cleanAnswer(event.target); }, true);
        form.addEventListener('compositionend', (event) => { if (isTextRule(event.target)) cleanAnswer(event.target); });
        form.addEventListener('paste', (event) => {
            const field = event.target;
            if (!isTextRule(field)) return;
            event.preventDefault();
            const room = (field.maxLength < 0 ? Infinity : field.maxLength) - field.value.length + field.selectionEnd - field.selectionStart;
            const text = (event.clipboardData?.getData('text') ?? '').replace(forbidden[field.dataset.answerFormat], '').slice(0, room);
            field.setRangeText(text, field.selectionStart, field.selectionEnd, 'end');
            field.dispatchEvent(new Event('input', { bubbles: true }));
        });

        /* Opsi "Lainnya": isian teks wajib saat opsinya dipilih, dan mengetik otomatis memilih opsinya */
        const otherSelectedFor = (questionId) => {
            const select = form.querySelector(`[data-other-select="${questionId}"]`);
            if (select) return select.value === @json(\App\Support\OtherChoiceAnswer::VALUE);
            return form.querySelector(`[data-other-toggle="${questionId}"]`)?.checked ?? false;
        };

        const syncOtherInput = (questionId) => {
            const input = form.querySelector(`[data-other-input="${questionId}"]`);
            if (!input) return;
            input.required = otherSelectedFor(questionId);
            if (!input.required) input.classList.remove('is-invalid');
        };

        const syncOtherFromTarget = (target) => {
            const otherInputId = target.dataset?.otherInput;
            if (otherInputId && target.value.trim() !== '') {
                const select = form.querySelector(`[data-other-select="${otherInputId}"]`);
                const toggle = form.querySelector(`[data-other-toggle="${otherInputId}"]`);
                if (select) select.value = @json(\App\Support\OtherChoiceAnswer::VALUE);
                if (toggle) toggle.checked = true;
            }
            const questionId = otherInputId ?? target.dataset?.otherSelect ?? target.dataset?.otherToggle
                ?? form.querySelector(`[data-other-toggle][name="${CSS.escape(target.name || '')}"]`)?.dataset.otherToggle;
            if (questionId) {
                syncOtherInput(questionId);
                if (otherSelectedFor(questionId) && (target.dataset?.otherToggle || target.dataset?.otherSelect)) {
                    form.querySelector(`[data-other-input="${questionId}"]`)?.focus();
                }
            }
        };

        form.querySelectorAll('[data-other-input]').forEach((input) => syncOtherInput(input.dataset.otherInput));

        /* Catatan hanya muncul untuk jawaban tertentu; teksnya tetap tersimpan bila responden berganti pilihan lalu kembali. */
        const noteFor = (name) => name ? form.querySelector(`[data-choice-note="${CSS.escape(name)}"]`) : null;
        const syncChoiceNote = (name) => {
            const box = noteFor(name);
            if (!box) return null;
            const source = form.querySelector(`input[name="${CSS.escape(name)}"]:checked,select[name="${CSS.escape(name)}"]`);
            const open = source?.value === box.dataset.noteValue;
            box.hidden = !open;
            box.querySelector('input,textarea').disabled = !open;
            return open ? box : null;
        };

        const onFieldChange = (target) => {
            const page = target.closest('[data-page]');
            if (!page) return;
            if (previewResult) previewResult.textContent = '';
            syncOtherFromTarget(target);
            syncConditions();
            const openNote = target.matches('input[type=radio],select') ? syncChoiceNote(target.name) : null;
            openNote?.querySelector('input,textarea').focus();
            target.classList.remove('is-invalid');
            if (canLeave(page)) {
                page.classList.remove('has-error');
                const pIdx = Number(page.dataset.index);
                numsWrap.querySelector(`.num[data-page-index="${pIdx}"]`)?.classList.remove('is-error');
            }
            refresh();

            // Auto-advance ke soal berikutnya setelah memilih opsi pilihan ganda
            if (target.type === 'radio' && !target.dataset.otherToggle && !openNote && page.dataset.kind === 'question' && current < pages.length - 1) {
                setTimeout(() => {
                    if (Number(page.dataset.index) === current && validateCurrent()) {
                        go(nextVisible(current, 1));
                    }
                }, 380);
            }
        };

        form.addEventListener('input', (event) => onFieldChange(event.target));
        form.addEventListener('change', (event) => onFieldChange(event.target));

        form.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && event.target.matches('input:not([type=submit])')) {
                event.preventDefault();
                nextBtn.click();
            }
        });
        document.addEventListener('keydown', (event) => {
            if (isDrawerOpen()) {
                if (event.key === 'Escape') closeDrawer();
                return;
            }
            if (event.target.matches('input[type=text],input[type=number],input[type=email],input[type=date],input[type=time],textarea,select')) {
                return;
            }
            if (previewScope === 'question') return;
            if (event.key === 'ArrowRight') {
                nextBtn.click();
            } else if (event.key === 'ArrowLeft') {
                prevBtn.click();
            }
        });

        /* Ripple effect interaktif saat klik */
        document.addEventListener('pointerdown', (event) => {
            const host = event.target.closest('.choice-item,.nav-btn,.num');
            if (!host || host.disabled) return;
            const rect = host.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height) / 2;
            const ripple = document.createElement('span');
            ripple.className = 'ripple';
            ripple.style.cssText = `width:${size}px;height:${size}px;left:${event.clientX - rect.left - size / 2}px;top:${event.clientY - rect.top - size / 2}px`;
            host.appendChild(ripple);
            ripple.addEventListener('animationend', () => ripple.remove());
        });

        /* Pratinjau seluruh kuesioner: data awal yang masih kosong diisi contoh, dan jawaban yang memunculkan soal ini dipilihkan. */
        if (previewScope !== null) {
            const samples = { identity_number: '3201010101900001', institution: 'Kementerian Contoh', facilitator_name: 'Pengajar Contoh' };
            fieldsOf(pages[0]).filter((field) => field.value === '').forEach((field) => {
                if (field.tagName === 'SELECT') field.selectedIndex = Math.min(1, field.options.length - 1);
                else field.value = samples[field.name] ?? '';
            });
            const seen = new Set();
            for (let page = pages[previewStart]; page?.dataset.showIfName && !seen.has(page);) {
                seen.add(page);
                const name = CSS.escape(page.dataset.showIfName);
                const select = form.querySelector(`select[name="${name}"]`);
                const radio = [...form.querySelectorAll(`input[name="${name}"]`)].find((input) => input.value === page.dataset.showIfValue);
                if (select) select.value = page.dataset.showIfValue;
                if (radio) radio.checked = true;
                page = (select ?? radio)?.closest('[data-page]');
            }
            form.querySelectorAll('[data-choice-note]').forEach((box) => syncChoiceNote(box.dataset.choiceNote));
        }

        pages[0].classList.add('is-active');
        syncConditions();
        refresh();
        if (previewStart !== -1) {
            go(previewStart);
            pages[previewStart].classList.remove('enter-next');
            isPreviewReady = true;
        }
        if (hasServerErrors) {
            const badIndex = pages.findIndex((p) => firstInvalid(p) !== null);
            if (badIndex > 0) go(badIndex);
        }
        centerActiveNumber();
    })();
</script>
</body>
</html>
