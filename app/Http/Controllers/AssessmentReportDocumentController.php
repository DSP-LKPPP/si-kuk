<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AssessmentSession;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Berita Acara dalam bentuk dokumen A4 berkop yang bisa dilihat, dicetak, dan diunduh.
 */
class AssessmentReportDocumentController extends Controller
{
    /** Baris keterangan yang lebih panjang dari ini dipecah agar tetap bisa pindah halaman. */
    private const int NOTE_LINE_LENGTH = 1200;

    public function __invoke(AssessmentSession $assessmentSession): View
    {
        Gate::authorize('view', $assessmentSession);

        $assessmentSession->load(['report', 'slots', 'questionnaireLevel']);
        $report = $assessmentSession->report;
        abort_if($report === null, 404, 'BAP kegiatan ini belum ada.');
        $report->setRelation('assessmentSession', $assessmentSession);

        return view('filament.resources.assessment-sessions.report-document', [
            'session' => $assessmentSession,
            'report' => $report,
            'activityNumber' => $assessmentSession->isManagedByMetabase() ? $assessmentSession->metabaseMapping?->external_group_id : null,
            'proctors' => $report->proctor_names ?: $assessmentSession->sessionMembers()->where('role', 'pengawas')->orderBy('id')->pluck('full_name')->filter()->implode(', '),
            'participants' => $assessmentSession->participantMembers()->orderBy('full_name')->orderBy('id')->get(),
            'noteLines' => $this->noteLines((string) $report->notes),
            'filename' => Str::slug('BAP '.Str::limit($assessmentSession->name, 80, '').' '.$assessmentSession->starts_at?->format('Y-m-d')).'.pdf',
        ]);
    }

    /**
     * @return list<array{text: string, style: string}>
     */
    private function noteLines(string $notes): array
    {
        return Str::of($notes)
            ->explode("\n")
            ->map(fn (string $line): string => trim($line))
            ->filter()
            ->flatMap(fn (string $line): array => collect(explode("\n", wordwrap($line, self::NOTE_LINE_LENGTH, "\n")))
                ->map(fn (string $text, int $index): array => ['text' => $text, 'style' => match (true) {
                    preg_match('/^(?:\d+|[A-Z])\.\s.{1,80}$/u', $line) === 1 && $index === 0 => 'heading',
                    preg_match('/^[a-z][.)]\s/', $line) === 1 && $index === 0 => 'subheading',
                    str_starts_with($line, '-') => 'item',
                    default => 'text',
                }])->all())
            ->values()
            ->all();
    }
}
