<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hasil Demo · {{ $form->name }} · KUK</title>
    <script>if (window.self !== window.top) document.documentElement.classList.add('is-framed');</script>
    <style>
        .is-framed .demo-exit{display:none!important}
        .is-framed:not([data-frame="laptop"]) *{scrollbar-width:none}
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#f4f7fb;color:#0f172a;font-size:14px;line-height:1.5}
        .wrap{width:min(860px,100% - 24px);margin:28px auto}
        .card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:22px;box-shadow:0 8px 24px rgba(15,23,42,.05)}
        .badge{display:inline-block;padding:3px 10px;border-radius:999px;background:#fff7e6;border:1px solid #f5c26b;color:#7a4b00;font-weight:800;font-size:11.5px;letter-spacing:.02em}
        h1{font-size:20px;margin:10px 0 4px}
        .muted{color:#64748b;font-size:13px}
        .ok{margin-top:14px;padding:12px 14px;border-radius:12px;background:#ecfdf3;border:1px solid #abefc6;color:#05603a;font-size:13px}
        table{width:100%;border-collapse:collapse;margin-top:16px;font-size:13px}
        th,td{text-align:left;vertical-align:top;padding:8px 10px;border-bottom:1px solid #eef2f6}
        th{background:#f8fafc;color:#475569;font-size:12px;text-transform:uppercase;letter-spacing:.04em}
        td.no{width:44px;color:#94a3b8}
        td.ans{width:45%;font-weight:600}
        td.empty{color:#94a3b8;font-weight:400}
        .actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:18px}
        .btn{display:inline-flex;align-items:center;padding:9px 16px;border-radius:10px;font-weight:700;font-size:13px;text-decoration:none;border:1px solid #cbd5e1;color:#0f172a;background:#fff}
        .btn.primary{background:#155eef;border-color:#155eef;color:#fff}
    </style>
</head>
<body>
<main class="wrap">
    <section class="card">
        <span class="badge">MODE DEMO</span>
        <h1>Demo selesai — tidak ada jawaban yang disimpan</h1>
        <p class="muted">
            {{ $form->name }} · Versi #{{ $version->version }}{{ $version->status === 'draft' ? ' (draf)' : '' }}
        </p>

        <div class="ok">
            Semua isian lolos validasi yang sama dengan pengisian sungguhan. Data tidak masuk ke Data Masuk, laporan, maupun kuota tautan.
        </div>

        <table>
            <thead>
                <tr><th>No</th><th>Pertanyaan</th><th>Jawaban demo</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td class="no">–</td>
                    <td>Nama responden</td>
                    <td class="ans">{{ $recap['respondent_name'] ?: '—' }}</td>
                </tr>
                @foreach($recap['answers'] ?? [] as $index => $row)
                    <tr>
                        <td class="no">{{ $index + 1 }}</td>
                        <td>{{ $row['label'] }}</td>
                        <td class="ans {{ $row['value'] === '—' ? 'empty' : '' }}">{{ $row['value'] }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td class="no">–</td>
                    <td>Kendala pelaksanaan</td>
                    <td class="ans">{{ ($recap['has_issue'] ?? false) ? 'Ya — '.($recap['issue_description'] ?? '') : 'Tidak ada kendala' }}</td>
                </tr>
            </tbody>
        </table>

        <div class="actions">
            <a class="btn primary" href="{{ $retryUrl }}">Ulangi demo</a>
            <a class="btn demo-exit" href="{{ $exitUrl }}">Kembali ke template</a>
        </div>
    </section>
</main>
</body>
</html>
