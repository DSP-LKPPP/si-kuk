<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyForms\Pages;

use App\Filament\Resources\SurveyForms\Pages\Concerns\ComparesFormVersions;
use App\Filament\Resources\SurveyForms\SurveyFormResource;
use App\Models\AssessmentSession;
use App\Models\SurveyForm;
use App\Services\SurveyFormBuilder;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\Gate;

class EditSurveyForm extends Page
{
    use ComparesFormVersions;

    protected static string $resource = SurveyFormResource::class;

    protected string $view = 'filament.resources.survey-forms.pages.edit-survey-form';

    protected static ?string $breadcrumb = 'Ubah';

    public SurveyForm|int|string $record;

    public function getTitle(): string
    {
        return $this->record->name;
    }

    public function mount(SurveyForm|int|string $record): void
    {
        $this->record = $record instanceof SurveyForm ? $record : SurveyForm::query()->findOrFail($record);
        Gate::authorize('update', $this->record);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('demoForm')
                ->label('Coba isi')
                ->icon('heroicon-o-play')
                ->color('gray')
                ->tooltip('Coba di tampilan HP, tablet, atau laptop. Jawaban tidak disimpan. Simpan draf dulu agar perubahan ikut tampil.')
                ->url(fn (): string => route('admin.survey-forms.preview', ['surveyForm' => $this->record]))
                ->openUrlInNewTab()
                ->visible(fn (): bool => $this->record->versions()->exists()),
            Action::make('publishForm')
                ->label(fn (): string => 'Publikasikan versi '.($this->record->versions()->orderByDesc('version')->value('version') ?? 1))
                ->icon('heroicon-o-paper-airplane')
                ->color('success')
                ->modalHeading(fn (): string => 'Review & Publikasikan Versi #'.($this->record->versions()->orderByDesc('version')->value('version') ?? 1))
                ->modalDescription('Periksa ringkasan penambahan, pengurangan, atau perubahan pertanyaan berikut serta catat alasan edit sebelum mempublikasikan.')
                ->modalSubmitActionLabel('Publikasikan Versi Ini')
                ->modalWidth('2xl')
                ->visible(fn (): bool => $this->record->versions()->orderByDesc('version')->value('status') === 'draft'
                    && Gate::allows('update', $this->record))
                ->schema(function (): array {
                    $latestVersion = $this->record->versions()->with(['sections.questions.options'])->orderByDesc('version')->first();
                    $previousVersion = $latestVersion
                        ? $this->record->versions()
                            ->with(['sections.questions.options'])
                            ->where('version', '<', $latestVersion->version)
                            ->orderByDesc('version')
                            ->first()
                        : null;

                    $diff = $latestVersion
                        ? SurveyFormBuilder::compareVersions($previousVersion, $latestVersion)
                        : [];

                    $isFirstVersion = ($latestVersion?->version ?? 1) <= 1;

                    $unclusteredCount = (int) SurveyFormBuilder::unclusteredQuestionCount($this->record, $latestVersion);

                    return [
                        Placeholder::make('diff_review')
                            ->hiddenLabel()
                            ->content(view('filament.resources.survey-forms.partials.publish-review-summary', [
                                'diff' => $diff,
                            ])),
                        Placeholder::make('cluster_review')
                            ->label('Kluster laporan')
                            ->content(fn (): string => "⚠ {$unclusteredCount} pertanyaan belum masuk kluster, sehingga tidak ikut dihitung pada nilai kluster laporan. Anda tetap dapat mempublikasikan, atau batalkan lalu pilih kluster di editor (tombol \"Pakai semua saran kluster\").")
                            ->visible($unclusteredCount > 0),
                        Textarea::make('change_summary')
                            ->label($isFirstVersion ? 'Catatan Publikasi Perdana' : 'Alasan Edit / Catatan Perubahan Versi')
                            ->placeholder($isFirstVersion
                                ? 'Contoh: Publikasi perdana standar kuesioner evaluasi pelaksanaan ujian.'
                                : 'Jelaskan alasan perubahan pada versi ini (contoh: Menambahkan pertanyaan evaluasi kendala teknis dan menghapus pertanyaan duplikat)...')
                            ->helperText('Catatan ini akan tersimpan permanen di Riwayat Versi sebagai bahan monitoring.')
                            ->default($isFirstVersion ? 'Publikasi perdana template form kuesioner.' : '')
                            ->required()
                            ->minLength(5)
                            ->maxLength(1000)
                            ->rows(3),
                    ];
                })
                ->action(function (array $data): void {
                    Gate::authorize('update', $this->record);

                    $latestVersion = $this->record->versions()->orderByDesc('version')->first();
                    if (! $latestVersion) {
                        Notification::make()->title('Belum ada versi template')->warning()->send();

                        return;
                    }

                    $published = SurveyFormBuilder::publishVersion(
                        $this->record,
                        (string) ($data['change_summary'] ?? ''),
                        auth()->id(),
                    );

                    $this->record->refresh();

                    Notification::make()
                        ->title("Versi #{$published->version} berhasil dipublikasikan")
                        ->body('Versi ini sekarang aktif ditayangkan untuk pengisian kuesioner.')
                        ->success()
                        ->send();
                }),
        ];
    }

    public function getViewData(): array
    {
        $latestVersion = $this->record->versions()->with(['publisher', 'sections.questions.options'])->orderByDesc('version')->first();
        $publishedVersion = $this->record->versions()->with(['publisher'])->where('status', 'published')->orderByDesc('version')->first();
        $previousVersion = $latestVersion
            ? $this->record->versions()
                ->with(['sections.questions.options'])
                ->where('version', '<', $latestVersion->version)
                ->orderByDesc('version')
                ->first()
            : null;

        return [
            'programs' => AssessmentSession::query()->with('questionnaireLevel')
                ->orderByDesc('starts_at')->orderByDesc('id')
                ->get(['id', 'name', 'code', 'delivery_mode', 'status', 'exam_scheme', 'questionnaire_level_id'])
                ->map(fn (AssessmentSession $program): array => [
                    'id' => $program->id, 'name' => $program->name, 'code' => $program->code,
                    'delivery_mode' => $program->delivery_mode, 'status' => $program->status,
                    'scheme' => $program->examSchemeLabel(),
                ])->all(),
            'initialSections' => SurveyFormBuilder::withClusterSuggestions($this->record, SurveyFormBuilder::loadSections($this->record, $latestVersion)),
            'clusterSchemes' => SurveyFormBuilder::clusterSchemeOptions($this->record),
            'usage' => SurveyFormBuilder::usageOptions($this->record),
            'form' => $this->record,
            'mode' => 'edit',
            'latestVersion' => $latestVersion,
            'publishedVersion' => $publishedVersion,
            'draftDiff' => ($latestVersion && $latestVersion->status === 'draft')
                ? SurveyFormBuilder::compareVersions($previousVersion, $latestVersion)
                : null,
            'versionHistory' => SurveyFormBuilder::versionHistory($this->record),
        ];
    }
}
