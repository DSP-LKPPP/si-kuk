@php
    use App\Models\AssessmentSessionReport;
    use App\Support\IdentityNumberDisplay;
    use Illuminate\Support\Str;

    $scheme = $session->examSchemeLabel();
    $start = $session->starts_at;
    $end = $session->ends_at;
    $dateLabel = match (true) {
        $start === null => null,
        $end === null || $start->isSameDay($end) => $start->translatedFormat('l, d F Y'),
        default => $start->translatedFormat('d F Y').' – '.$end->translatedFormat('d F Y'),
    };
    $slots = $session->slots->where('is_cancelled', false);
    $details = [
        'ID Kegiatan' => $activityNumber,
        'Pelaksana Uji Kompetensi' => $session->name,
        'Skema Ujian' => $scheme,
        'Hari/Tanggal' => $dateLabel,
        'Sesi Ujian' => $slots->map->label()->implode("\n"),
        'Lokasi Ujian' => $session->displayLocation() ?: $report->location,
        'Nama Pengawas' => $proctors,
    ];
    // Tanpa satu pun skor berarti hasil ujian belum ditarik, bukan semua peserta tidak punya skor.
    $withoutScore = $participants->whereNotNull('exam_score')->isEmpty() ? null : $participants->whereNull('exam_score')->count();
    $results = [
        'Peserta Terdaftar' => $report->registered(),
        'Peserta Hadir' => AssessmentSessionReport::withRate($report->attended, $report->attendanceRate()),
        'Peserta Tidak Hadir' => AssessmentSessionReport::withRate($report->absent(), $report->absenceRate()),
        'Peserta Tanpa Skor' => $withoutScore,
        'Peserta Lulus' => $report->passed,
        'Peserta Terdiskualifikasi' => $report->disqualified,
        'Nilai Tertinggi' => $report->highest_score,
        'Nilai Terendah' => $report->lowest_score,
        'Persentase Lulus' => $report->passRate() === null ? null : str_replace('.', ',', (string) $report->passRate()).'%',
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Berita Acara · {{ $session->name }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #e5e7eb; font-family: Arial, Helvetica, sans-serif; }
        .toolbar { position: sticky; top: 0; z-index: 2; display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 8px; padding: 10px 16px; background: #fff; border-bottom: 1px solid #d1d5db; font-size: 14px; }
        .toolbar [role="status"] { margin-right: auto; color: #4b5563; }
        .toolbar button { padding: 8px 16px; border: 1px solid #9ca3af; border-radius: 6px; background: #fff; color: #111827; font: inherit; font-weight: 600; cursor: pointer; }
        .toolbar button.primary { border-color: #b91c1c; background: #b91c1c; color: #fff; }
        .toolbar button:disabled { opacity: .55; cursor: progress; }
        .viewer { overflow-x: auto; padding: 20px; }
        .sheet { position: relative; width: 794px; height: 1122px; margin: 0 auto 20px; padding: 48px 60px 56px; overflow: hidden; background: #fff; color: #000; font-family: Arial, Helvetica, sans-serif; font-size: 13px; line-height: 1.45; }
        .sheet-body { display: flow-root; height: 1000px; overflow: hidden; }
        .sheet-footer { position: absolute; right: 60px; bottom: 24px; left: 60px; display: flex; justify-content: space-between; color: #4b5563; font-size: 10px; }
        .doc-source { width: 794px; margin: 0 auto; padding: 48px 60px; background: #fff; font-size: 13px; line-height: 1.45; }
        .doc-head { display: flex; align-items: center; justify-content: space-between; gap: 24px; padding-bottom: 12px; border-bottom: 3px double #000; }
        .doc-head img { display: block; width: 300px; height: 78px; }
        .doc-address { font-size: 11px; line-height: 1.5; text-align: right; }
        .doc-title { margin: 22px 0 18px; font-size: 15px; font-weight: 700; line-height: 1.5; text-align: center; text-transform: uppercase; }
        .doc-section { margin: 16px 0 6px; font-size: 13px; font-weight: 700; }
        .doc-details { width: 100%; border-collapse: collapse; }
        .doc-details th, .doc-details td { padding: 3px 0; text-align: left; vertical-align: top; font-weight: 400; overflow-wrap: anywhere; white-space: pre-line; }
        .doc-details th { width: 190px; }
        .doc-details .colon { width: 14px; }
        .doc-table { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 11px; line-height: 1.35; }
        .doc-table th, .doc-table td { padding: 5px 6px; border: 1px solid #000; text-align: left; vertical-align: top; overflow-wrap: anywhere; }
        .doc-table th { background: #f3f4f6; text-align: center; vertical-align: middle; }
        .doc-table .center { text-align: center; }
        .doc-note { margin: 0 0 3px; overflow-wrap: anywhere; }
        .doc-note-heading { margin-top: 8px; font-weight: 700; }
        .doc-note-subheading { padding-left: 16px; }
        .doc-note-item { padding-left: 42px; text-indent: -10px; }
        .doc-note-text { padding-left: 16px; }
        .doc-sign { display: flex; justify-content: flex-end; margin-top: 32px; }
        .doc-sign > div { width: 280px; text-align: center; }
        .doc-sign-date { display: flex; align-items: flex-end; gap: 6px; height: 24px; margin-bottom: 6px; }
        .doc-sign-date span { flex: 1; border-bottom: 1px solid #000; }
        .doc-sign-space { height: 76px; }
        .doc-sign-name { border-bottom: 1px solid #000; }
        @page { size: A4 portrait; margin: 0; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .viewer { padding: 0; overflow: visible; }
            .sheet { margin: 0; break-after: page; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .sheet:last-child { break-after: auto; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <span role="status" id="status"></span>
        <button type="button" id="print">Cetak</button>
        <button type="button" id="download" class="primary">Unduh PDF</button>
    </div>

    <main class="viewer" id="viewer">
        {{-- Isi dokumen dalam satu alur; skrip di bawah membaginya ke halaman A4. --}}
        <div class="doc-source" id="source">
            <header class="doc-head">
                <img src="{{ asset('images/logo-lkpp.png') }}" alt="Logo LKPP">
                <div class="doc-address">
                    Kompleks Rasuna Epicentrum<br>
                    Jl. Epicentrum Tengah Lot 11 B<br>
                    Jakarta Selatan, DKI Jakarta 12940
                </div>
            </header>
            <h1 class="doc-title">
                Berita Acara Hasil Uji Kompetensi {{ $scheme }}<br>
                Pengadaan Barang/Jasa Pemerintah<br>
                Lembaga Kebijakan Pengadaan Barang/Jasa Pemerintah
            </h1>

            @foreach (['A. Data Pelaksanaan' => $details, 'B. Hasil Ujian' => $results] as $heading => $rows)
                <h2 class="doc-section" data-keep>{{ $heading }}</h2>
                <table class="doc-details">
                    <tbody>
                        @foreach ($rows as $label => $value)
                            <tr><th scope="row">{{ $label }}</th><td class="colon">:</td><td>{{ filled($value) ? $value : '—' }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @endforeach

            <h2 class="doc-section" data-keep>C. Hasil Ujian Peserta</h2>
            <table class="doc-table" data-split>
                <colgroup>
                    <col style="width: 28px"><col style="width: 76px"><col><col style="width: 124px"><col style="width: 112px"><col style="width: 40px"><col style="width: 66px"><col style="width: 88px">
                </colgroup>
                <thead>
                    <tr><th>No</th><th>No. Ujian</th><th>Nama</th><th>NIP</th><th>NIK</th><th>Skor</th><th>Hasil</th><th>No. Sertifikat</th></tr>
                </thead>
                <tbody>
                    @forelse ($participants as $participant)
                        <tr>
                            <td class="center">{{ $loop->iteration }}</td>
                            <td class="center">{{ $participant->exam_number ?? '—' }}</td>
                            <td>{{ $participant->full_name }}</td>
                            <td>{{ IdentityNumberDisplay::forCurrentUser($participant->nip) ?? '—' }}</td>
                            <td>{{ IdentityNumberDisplay::forCurrentUser($participant->identity_number) ?? '—' }}</td>
                            <td class="center">{{ $participant->exam_score === null ? '—' : str_replace('.', ',', (string) $participant->exam_score) }}</td>
                            <td class="center">{{ $participant->exam_result ? Str::ucfirst(Str::lower($participant->exam_result)) : '—' }}</td>
                            <td>{{ $participant->certificate_number ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="center">Data peserta belum ada.</td></tr>
                    @endforelse
                </tbody>
            </table>

            <h2 class="doc-section" data-keep>D. Keterangan</h2>
            @forelse ($noteLines as $line)
                <p class="doc-note doc-note-{{ $line['style'] }}" @if (in_array($line['style'], ['heading', 'subheading'], true)) data-keep @endif>{{ $line['text'] }}</p>
            @empty
                <p class="doc-note">—</p>
            @endforelse

            <div class="doc-sign">
                <div>
                    <div class="doc-sign-date"><span></span>,<span></span></div>
                    <div>Pengawas Ujian,</div>
                    <div class="doc-sign-space"></div>
                    <div class="doc-sign-name"></div>
                </div>
            </div>
        </div>
    </main>

    <script src="{{ asset('vendor/html2pdf.bundle.min.js') }}"></script>
    <script>
        (() => {
            const viewer = document.getElementById('viewer');
            const source = document.getElementById('source');
            const status = document.getElementById('status');
            const printButton = document.getElementById('print');
            const downloadButton = document.getElementById('download');
            const filename = @js($filename);
            let body = null;

            const addSheet = () => {
                const previous = body;
                const sheet = document.createElement('section');
                sheet.className = 'sheet';
                body = document.createElement('div');
                body.className = 'sheet-body';
                sheet.append(body);
                viewer.append(sheet);
                // Judul bagian tidak boleh tertinggal sendirian di bawah halaman sebelumnya.
                while (previous && previous.children.length > 1 && previous.lastElementChild.hasAttribute('data-keep')) {
                    body.prepend(previous.lastElementChild);
                }
            };
            const isOverflowing = () => body.scrollHeight > body.clientHeight;

            const addBlock = (block) => {
                body.append(block);
                if (isOverflowing() && body.children.length > 1) {
                    block.remove();
                    addSheet();
                    body.append(block);
                }
            };

            const addTable = (table) => {
                const startTable = () => {
                    const part = table.cloneNode(false);
                    part.append(...[...table.querySelectorAll(':scope > colgroup, :scope > thead')].map((node) => node.cloneNode(true)));
                    const rows = document.createElement('tbody');
                    part.append(rows);
                    body.append(part);
                    return { part, rows };
                };
                let current = startTable();
                for (const row of [...table.tBodies[0].rows]) {
                    current.rows.append(row);
                    if (isOverflowing() && (current.rows.rows.length > 1 || body.children.length > 1)) {
                        row.remove();
                        if (current.rows.rows.length === 0) current.part.remove();
                        addSheet();
                        current = startTable();
                        current.rows.append(row);
                    }
                }
            };

            addSheet();
            for (const block of [...source.children]) {
                block.hasAttribute('data-split') ? addTable(block) : addBlock(block);
            }
            source.remove();

            const sheets = [...viewer.querySelectorAll('.sheet')];
            sheets.forEach((sheet, index) => {
                const footer = document.createElement('div');
                footer.className = 'sheet-footer';
                const origin = document.createElement('span');
                origin.textContent = 'Berita Acara Hasil Uji Kompetensi';
                const page = document.createElement('span');
                page.textContent = `Halaman ${index + 1} dari ${sheets.length}`;
                footer.append(origin, page);
                sheet.append(footer);
            });

            printButton.addEventListener('click', () => window.print());

            downloadButton.addEventListener('click', async () => {
                if (typeof window.html2pdf !== 'function') {
                    status.textContent = 'Komponen PDF gagal dimuat. Muat ulang halaman, atau pakai Cetak lalu pilih Simpan sebagai PDF.';
                    return;
                }
                downloadButton.disabled = true;
                try {
                    const jsPDF = { unit: 'mm', format: 'a4', orientation: 'portrait', compress: true };
                    let pdf = null;
                    for (const [index, sheet] of sheets.entries()) {
                        status.textContent = `Menyiapkan halaman ${index + 1} dari ${sheets.length}…`;
                        const worker = window.html2pdf().set({
                            margin: 0,
                            jsPDF,
                            html2canvas: { scale: 2, logging: false, backgroundColor: '#ffffff', scrollX: 0, scrollY: 0, width: sheet.offsetWidth, height: sheet.offsetHeight },
                        }).from(sheet);
                        await worker.toCanvas();
                        const canvas = await worker.get('canvas');
                        if (pdf === null) {
                            await worker.toPdf();
                            pdf = await worker.get('pdf');
                            while (pdf.internal.getNumberOfPages() > 1) pdf.deletePage(pdf.internal.getNumberOfPages());
                        } else {
                            pdf.addPage();
                            pdf.addImage(canvas.toDataURL('image/jpeg', 0.92), 'JPEG', 0, 0, pdf.internal.pageSize.getWidth(), pdf.internal.pageSize.getHeight(), undefined, 'FAST');
                        }
                        document.querySelectorAll('.html2pdf__overlay').forEach((node) => node.remove());
                    }
                    pdf.save(filename);
                    status.textContent = 'PDF tersimpan di folder unduhan.';
                } catch (error) {
                    console.error('Gagal membuat PDF BAP:', error);
                    status.textContent = 'PDF gagal dibuat. Pakai Cetak lalu pilih Simpan sebagai PDF.';
                } finally {
                    document.querySelectorAll('.html2pdf__overlay').forEach((node) => node.remove());
                    downloadButton.disabled = false;
                }
            });
        })();
    </script>
</body>
</html>
