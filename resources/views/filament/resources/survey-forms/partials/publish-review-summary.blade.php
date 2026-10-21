@php
    /** @var array<string, mixed> $diff */
    $counts = $diff['counts'] ?? [];
    $isInitial = (bool) ($diff['is_initial'] ?? false);
    $currVer = (int) ($diff['current_version'] ?? 1);
    $prevVer = $diff['previous_version'] ?? null;
    $addedQ = $diff['added_questions'] ?? [];
    $removedQ = $diff['removed_questions'] ?? [];
    $modifiedQ = $diff['modified_questions'] ?? [];
    $addedSec = $diff['added_sections'] ?? [];
    $removedSec = $diff['removed_sections'] ?? [];
    $modifiedSec = $diff['modified_sections'] ?? [];
@endphp

<div style="font-size:13px;line-height:1.55;color:var(--fi-text-color,#0f172a)">
    <div style="padding:12px 14px;border-radius:12px;border:1px solid color-mix(in srgb,var(--fi-primary-color,#2563eb) 25%,transparent);background:color-mix(in srgb,var(--fi-primary-color,#2563eb) 8%,transparent);margin-bottom:14px">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap">
            <div>
                <strong style="font-size:14px">
                    @if($isInitial)
                        Publikasi Perdana · Versi #{{ $currVer }}
                    @else
                        Review Perubahan · Versi #{{ $prevVer }} → Versi #{{ $currVer }}
                    @endif
                </strong>
                <div style="font-size:12px;opacity:.82;margin-top:2px">
                    {{ $diff['summary_line'] ?? '' }}
                </div>
            </div>
            <span style="padding:4px 10px;border-radius:999px;font-size:11px;font-weight:700;background:#16a34a1a;color:#15803d;border:1px solid #16a34a40">
                Total: {{ $counts['total_sections'] ?? 0 }} Bagian · {{ $counts['total_questions'] ?? 0 }} Pertanyaan
            </span>
        </div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-bottom:14px">
        <div style="padding:10px 12px;border-radius:10px;background:#16a34a12;border:1px solid #16a34a35">
            <div style="font-size:18px;font-weight:800;color:#15803d">+{{ $counts['added_questions'] ?? 0 }}</div>
            <div style="font-size:11px;color:#166534;font-weight:600">Pertanyaan Ditambahkan</div>
        </div>
        <div style="padding:10px 12px;border-radius:10px;background:#f59e0b14;border:1px solid #f59e0b40">
            <div style="font-size:18px;font-weight:800;color:#b45309">~{{ $counts['modified_questions'] ?? 0 }}</div>
            <div style="font-size:11px;color:#92400e;font-weight:600">Pertanyaan Diubah</div>
        </div>
        <div style="padding:10px 12px;border-radius:10px;background:#ef444412;border:1px solid #ef444435">
            <div style="font-size:18px;font-weight:800;color:#dc2626">-{{ $counts['removed_questions'] ?? 0 }}</div>
            <div style="font-size:11px;color:#991b1b;font-weight:600">Pertanyaan Dihapus</div>
        </div>
    </div>

    <div style="max-height:280px;overflow-y:auto;border:1px solid var(--fi-border,#e5e7eb);border-radius:12px;padding:12px;display:grid;gap:10px">
        @if(count($addedSec) > 0 || count($removedSec) > 0 || count($modifiedSec) > 0)
            <div>
                <div style="font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;opacity:.7;margin-bottom:6px">Perubahan Bagian</div>
                @foreach($addedSec as $sec)
                    <div style="padding:6px 10px;border-radius:8px;background:#16a34a10;color:#15803d;font-size:12px;margin-bottom:4px">
                        <b>+ Bagian baru:</b> {{ $sec['title'] }} ({{ $sec['question_count'] }} pertanyaan)
                    </div>
                @endforeach
                @foreach($modifiedSec as $sec)
                    <div style="padding:6px 10px;border-radius:8px;background:#f59e0b12;color:#b45309;font-size:12px;margin-bottom:4px">
                        <b>~ Bagian diubah:</b> {{ implode(' · ', $sec['changes'] ?? []) }}
                    </div>
                @endforeach
                @foreach($removedSec as $sec)
                    <div style="padding:6px 10px;border-radius:8px;background:#ef444410;color:#dc2626;font-size:12px;margin-bottom:4px">
                        <b>- Bagian dihapus:</b> {{ $sec['title'] }}
                    </div>
                @endforeach
            </div>
        @endif

        @if(count($addedQ) > 0)
            <div>
                <div style="font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;color:#15803d;margin-bottom:6px">
                    + Pertanyaan Ditambahkan ({{ count($addedQ) }})
                </div>
                @foreach($addedQ as $q)
                    <div style="padding:8px 10px;border-radius:8px;background:#16a34a0d;border-left:3px solid #16a34a;margin-bottom:5px;font-size:12px">
                        <div style="font-weight:700">{{ $q['label'] }}</div>
                        <div style="font-size:11px;opacity:.75;margin-top:2px">Bagian: {{ $q['section'] }} · Tipe: {{ $q['type'] }} · {{ !empty($q['is_required']) ? 'Wajib' : 'Opsional' }}</div>
                    </div>
                @endforeach
            </div>
        @endif

        @if(count($modifiedQ) > 0)
            <div>
                <div style="font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;color:#b45309;margin-bottom:6px">
                    ~ Pertanyaan Diubah ({{ count($modifiedQ) }})
                </div>
                @foreach($modifiedQ as $q)
                    <div style="padding:8px 10px;border-radius:8px;background:#f59e0b10;border-left:3px solid #f59e0b;margin-bottom:5px;font-size:12px">
                        <div style="font-weight:700">{{ $q['label'] }}</div>
                        <ul style="margin:4px 0 0 16px;padding:0;font-size:11px;opacity:.88">
                            @foreach($q['changes'] ?? [] as $change)
                                <li>{{ $change }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        @endif

        @if(count($removedQ) > 0)
            <div>
                <div style="font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;color:#dc2626;margin-bottom:6px">
                    - Pertanyaan Dihapus ({{ count($removedQ) }})
                </div>
                @foreach($removedQ as $q)
                    <div style="padding:8px 10px;border-radius:8px;background:#ef44440d;border-left:3px solid #ef4444;margin-bottom:5px;font-size:12px">
                        <div style="font-weight:700;text-decoration:line-through">{{ $q['label'] }}</div>
                        <div style="font-size:11px;opacity:.75;margin-top:2px">Bagian: {{ $q['section'] }} · Tipe: {{ $q['type'] }}</div>
                    </div>
                @endforeach
            </div>
        @endif

        @if(count($addedQ) === 0 && count($modifiedQ) === 0 && count($removedQ) === 0 && count($addedSec) === 0 && count($removedSec) === 0 && count($modifiedSec) === 0)
            <div style="padding:10px;text-align:center;opacity:.75;font-size:12px">
                Tidak ada penambahan atau pengurangan butir pertanyaan dibanding versi sebelumnya (perubahan pada metadata/pengaturan template).
            </div>
        @endif
    </div>
</div>

