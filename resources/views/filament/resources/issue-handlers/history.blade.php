<div style="display:grid;gap:12px">
    @forelse($issues as $issue)
        <article style="border:1px solid rgba(148,163,184,.35);border-radius:12px;padding:12px 14px">
            <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:4px 12px;font-size:13px">
                <a href="{{ \App\Filament\Resources\AssessmentSessions\AssessmentSessionResource::getUrl('view', ['record' => $issue->assessment_session_id]) }}" style="font-weight:700;text-decoration:underline">{{ $issue->assessmentSession->name }}</a>
                <span style="opacity:.7">{{ $issue->reported_at?->translatedFormat('d M Y, H.i') ?? 'Waktu tidak tercatat' }}</span>
            </div>
            <p style="margin-top:6px;font-size:14px;white-space:pre-line;overflow-wrap:anywhere">{{ $issue->issue_description ?: 'Tanpa keterangan' }}</p>
        </article>
    @empty
        <p>Belum ada kendala yang tercatat untuk petugas ini.</p>
    @endforelse
</div>
