@php
    /** @var list<array<string, mixed>> $versionHistory */
    $versionHistory = $versionHistory ?? [];
@endphp

<section class="kb-card" style="margin-top:16px">
    <div class="kb-head">
        <div>
            <h2>Riwayat Versi & Monitoring Perubahan</h2>
            <p>Rekam jejak setiap versi edit, penambahan/pengurangan butir pertanyaan, dan alasan publikasi.</p>
        </div>
        <span class="kb-chip">{{ count($versionHistory) }} Versi</span>
    </div>
    <div class="kb-body" style="display:grid;gap:12px">
        @forelse($versionHistory as $item)
            @php
                $vStatus = (string) ($item['status'] ?? 'draft');
                $vDiff = $item['diff'] ?? [];
                $vCounts = $vDiff['counts'] ?? [];
                $badgeStyle = match ($vStatus) {
                    'published' => 'background:#16a34a18;color:#15803d;border:1px solid #16a34a40',
                    'draft' => 'background:#f59e0b18;color:#b45309;border:1px solid #f59e0b45',
                    default => 'background:#64748b16;color:var(--kb-muted,#64748b);border:1px solid var(--kb-line,#e2e8f0)',
                };
            @endphp
            <div style="border:1px solid var(--kb-line,#e5e7eb);border-radius:13px;padding:14px 16px;background:var(--kb-card,#fff)">
                <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;flex-wrap:wrap">
                    <div>
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                            <strong style="font-size:14px;color:var(--kb-text,#0f172a)">Versi #{{ $item['version'] }}</strong>
                            <span style="padding:3px 9px;border-radius:999px;font-size:10px;font-weight:750;{{ $badgeStyle }}">
                                {{ $item['status_label'] }}
                            </span>
                            @if(($item['submissions_count'] ?? 0) > 0)
                                <span style="padding:3px 8px;border-radius:999px;font-size:10px;font-weight:700;background:var(--kb-soft,#eff6ff);color:var(--kb-primary,#2563eb)">
                                    {{ $item['submissions_count'] }} Responden
                                </span>
                            @endif
                        </div>
                        <div style="font-size:11px;color:var(--kb-muted,#64748b);margin-top:4px">
                            @if($item['published_at'])
                                Dipublikasikan pada <b>{{ $item['published_at'] }}</b>
                                @if($item['publisher_name'])
                                    oleh <b>{{ $item['publisher_name'] }}</b>
                                @endif
                            @else
                                Terakhir disimpan sebagai draf pada <b>{{ $item['updated_at'] }}</b>
                            @endif
                        </div>
                    </div>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;font-size:11px;font-weight:700">
                        @if(($vCounts['added_questions'] ?? 0) > 0)
                            <span style="padding:3px 8px;border-radius:7px;background:#16a34a14;color:#15803d">+{{ $vCounts['added_questions'] }} Ditambah</span>
                        @endif
                        @if(($vCounts['modified_questions'] ?? 0) > 0)
                            <span style="padding:3px 8px;border-radius:7px;background:#f59e0b16;color:#b45309">~{{ $vCounts['modified_questions'] }} Diubah</span>
                        @endif
                        @if(($vCounts['removed_questions'] ?? 0) > 0)
                            <span style="padding:3px 8px;border-radius:7px;background:#ef444414;color:#dc2626">-{{ $vCounts['removed_questions'] }} Dihapus</span>
                        @endif
                        <span style="padding:3px 8px;border-radius:7px;border:1px solid var(--kb-line,#e5e7eb);color:var(--kb-muted,#64748b)">
                            {{ $vCounts['total_questions'] ?? 0 }} Pertanyaan
                        </span>
                    </div>
                </div>

                @if(!empty($item['change_summary']))
                    <div style="margin-top:10px;padding:9px 12px;border-radius:9px;background:var(--kb-soft,#f8fafc);border-left:3px solid var(--kb-primary,#2563eb);font-size:12px;color:var(--kb-text,#0f172a)">
                        <span style="font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;color:var(--kb-muted,#64748b);display:block;margin-bottom:2px">
                            Alasan Edit / Catatan Versi
                        </span>
                        {{ $item['change_summary'] }}
                    </div>
                @endif

                <details style="margin-top:10px;font-size:12px">
                    <summary style="cursor:pointer;font-weight:700;color:var(--kb-primary,#2563eb);font-size:11px;user-select:none">
                        Lihat rincian perubahan ({{ $vDiff['summary_line'] ?? 'Ringkasan versi' }})
                    </summary>
                    <div style="margin-top:8px;padding-top:8px;border-top:1px dashed var(--kb-line,#e5e7eb);display:grid;gap:6px">
                        @foreach($vDiff['added_questions'] ?? [] as $aq)
                            <div style="padding:6px 9px;border-radius:7px;background:#16a34a0d;color:#15803d;font-size:11px">
                                <b>+ Ditambahkan:</b> {{ $aq['label'] }} <span style="opacity:.75">({{ $aq['section'] }} · {{ $aq['type'] }})</span>
                            </div>
                        @endforeach
                        @foreach($vDiff['modified_questions'] ?? [] as $mq)
                            <div style="padding:6px 9px;border-radius:7px;background:#f59e0b10;color:#b45309;font-size:11px">
                                <b>~ Diubah:</b> {{ $mq['label'] }}
                                <div style="margin-top:2px;opacity:.88">{{ implode(' · ', $mq['changes'] ?? []) }}</div>
                            </div>
                        @endforeach
                        @foreach($vDiff['removed_questions'] ?? [] as $rq)
                            <div style="padding:6px 9px;border-radius:7px;background:#ef44440d;color:#dc2626;font-size:11px">
                                <b>- Dihapus:</b> <span style="text-decoration:line-through">{{ $rq['label'] }}</span> <span style="opacity:.75">({{ $rq['section'] }})</span>
                            </div>
                        @endforeach
                        @if(empty($vDiff['added_questions']) && empty($vDiff['modified_questions']) && empty($vDiff['removed_questions']))
                            <div style="color:var(--kb-muted,#64748b);font-size:11px">
                                Tidak ada penambahan atau pengurangan butir pertanyaan pada versi ini.
                            </div>
                        @endif
                    </div>
                </details>
            </div>
        @empty
            <div class="kb-empty">Belum ada riwayat versi pada template ini.</div>
        @endforelse
    </div>
</section>

