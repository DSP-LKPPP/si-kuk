@php
    use App\Filament\Resources\SurveyImportBatches\SurveyImportBatchResource;
    use App\Services\GoogleFormResponseImporter as Importer;

    $batch = $this->batch();
    $ready = $this->rowsWith(Importer::READY);
    $done = $this->rowsWith(Importer::ALREADY_SUBMITTED);
    $problems = $this->rowsWith(Importer::PROBLEM);
    $pairedInOrder = count(array_filter($ready, static fn (array $row): bool => $row['is_paired_in_order'] ?? false));
@endphp
<x-filament-panels::page>
    <style>
        .gf-counts{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px}
        .gf-counts div{border:1px solid rgba(148,163,184,.3);border-radius:12px;padding:14px 16px}
        .gf-counts b{display:block;font-size:24px;line-height:1.2}
        .gf-counts span{font-size:13px;opacity:.8}
        .gf-table{overflow-x:auto;margin-top:12px}
        .gf-table table{width:100%;border-collapse:collapse;font-size:14px}
        .gf-table th,.gf-table td{padding:10px 12px;text-align:left;vertical-align:top;border-top:1px solid rgba(148,163,184,.25)}
        .gf-table th{font-weight:600;border-top:0}
        .gf-table td:nth-child(2){overflow-wrap:anywhere}
        .gf-actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:18px}
        .gf-progress{height:8px;border-radius:99px;background:rgba(148,163,184,.25);overflow:hidden}
        .gf-progress i{display:block;height:100%;background:var(--primary-500);transition:width .3s}
    </style>

    @if($batch === null)
        <x-filament::section>
            <form wire:submit="check">
                {{ $this->form }}
                <div class="gf-actions">
                    <x-filament::button type="submit" :color="$result ? 'gray' : 'primary'" wire:target="check">Periksa file</x-filament::button>
                </div>
            </form>
        </x-filament::section>
    @endif

    @if($batch !== null)
        <x-filament::section :heading="$batch->status === 'processing' ? 'Sedang mengimport…' : 'Import selesai'" :description="$result['form'] ?? null">
            @if($batch->status === 'processing')
                <div wire:poll.500ms="importNext" role="status">
                    <div class="gf-progress"><i style="width:{{ (int) round($batch->processed_rows / max(1, $batch->total_rows) * 100) }}%"></i></div>
                    <p style="margin-top:10px;font-size:14px">{{ $batch->processed_rows }} dari {{ $batch->total_rows }} jawaban. Jangan tutup halaman ini.</p>
                </div>
            @else
                <p role="status">{{ $batch->success_rows }} jawaban sudah masuk ke Hasil Kuesioner.@if($batch->failed_rows > 0) {{ $batch->failed_rows }} gagal; alasannya ada di detail import.@endif</p>
                <div class="gf-actions">
                    <x-filament::button tag="a" :href="SurveyImportBatchResource::getUrl('view', ['record' => $batch])">Lihat detail</x-filament::button>
                    <x-filament::button tag="a" color="gray" :href="static::getResource()::getUrl('import-google-form')">Import file lain</x-filament::button>
                </div>
            @endif
        </x-filament::section>
    @elseif($result !== null)
        <x-filament::section heading="Hasil pemeriksaan" :description="$result['form']">
            <div class="gf-counts">
                <div><b>{{ count($ready) }}</b><span>siap diimport</span></div>
                <div><b>{{ count($done) }}</b><span>sudah pernah masuk, dilewati</span></div>
                <div><b>{{ count($problems) }}</b><span>perlu diperbaiki</span></div>
            </div>
            @if($pairedInOrder > 0)
                <p style="margin-top:14px;font-size:14px;line-height:1.6">{{ $pairedInOrder }} jawaban berasal dari orang yang punya beberapa kegiatan bernama sama pada hari itu. Jawabannya dipasangkan berurutan, mulai dari kegiatan paling awal yang belum diisi.</p>
            @endif
            @if($ready !== [])
                <div class="gf-actions">
                    <x-filament::button wire:click="startImport" wire:target="startImport" icon="heroicon-o-arrow-up-tray">Import {{ count($ready) }} jawaban</x-filament::button>
                </div>
            @endif
        </x-filament::section>
    @endif

    @if($problems !== [])
        <x-filament::section heading="Perlu diperbaiki" description="Betulkan di spreadsheet, unduh lagi, lalu unggah ulang. Baris yang sudah masuk tidak akan ganda.">
            <div class="gf-table">
                <table>
                    <thead><tr><th>Baris</th><th>Yang ditulis</th><th>Masalah</th></tr></thead>
                    <tbody>
                        @foreach(array_slice($problems, 0, 100) as $row)
                            <tr><td>{{ $row['number'] }}</td><td>{{ $row['identity'] ?: '—' }}</td><td>{{ $row['message'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
                @if(count($problems) > 100)
                    <p style="padding:10px 12px;font-size:14px">Menampilkan 100 dari {{ count($problems) }} baris.</p>
                @endif
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
