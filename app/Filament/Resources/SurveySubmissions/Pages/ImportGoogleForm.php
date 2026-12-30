<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveySubmissions\Pages;

use App\Filament\Resources\SurveySubmissions\SurveySubmissionResource;
use App\Models\SurveyImportBatch;
use App\Services\GoogleFormResponseImporter;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Throwable;

class ImportGoogleForm extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = SurveySubmissionResource::class;

    protected string $view = 'filament.resources.survey-submissions.pages.import-google-form';

    protected static ?string $title = 'Import Google Form';

    protected ?string $subheading = 'Masukkan jawaban dari Google Form cadangan. Template, responden, dan kegiatannya dikenali otomatis.';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    #[Locked]
    public ?string $path = null;

    #[Locked]
    public string $filename = '';

    /** @var array{form: string, rows: list<array<string, mixed>>}|null */
    #[Locked]
    public ?array $result = null;

    #[Locked]
    public ?int $batchId = null;

    public static function canAccess(array $parameters = []): bool
    {
        return SurveySubmissionResource::canCreate();
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            FileUpload::make('file')->label('File jawaban')->disk('local')->directory('google-form-imports')->storeFileNamesIn('file_name')
                ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'text/csv', 'application/csv'])
                ->maxSize(20480)->required()
                ->helperText('Di spreadsheet jawaban, pilih File → Download → Microsoft Excel (.xlsx). Aman diunggah berulang kali karena jawaban yang sudah masuk dilewati.'),
        ]);
    }

    public function check(): void
    {
        $this->reset('path', 'filename', 'result', 'batchId');

        try {
            $state = $this->form->getState();
            $path = (string) (is_array($state['file']) ? reset($state['file']) : $state['file']);
            $names = $state['file_name'] ?? null;
            $this->result = app(GoogleFormResponseImporter::class)->check($path);
            $this->path = $path;
            $this->filename = basename((string) (is_array($names) ? reset($names) : $names)) ?: basename($path);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Notification::make()->title('File belum bisa dibaca')->body($exception->getMessage())->danger()->persistent()->send();
        }
    }

    public function startImport(): void
    {
        $rowNumbers = array_column($this->rowsWith(GoogleFormResponseImporter::READY), 'number');
        if ($this->path === null || $rowNumbers === [] || $this->batchId !== null) {
            return;
        }

        $this->batchId = app(GoogleFormResponseImporter::class)->start($this->path, $this->filename, $rowNumbers, auth()->id())->id;
        $this->importNext();
    }

    /**
     * Dipanggil berulang oleh halaman sampai semua baris selesai.
     */
    public function importNext(): void
    {
        $batch = $this->batch();
        if ($batch === null || $batch->status !== 'processing') {
            return;
        }

        app(GoogleFormResponseImporter::class)->importNext($batch);
    }

    public function batch(): ?SurveyImportBatch
    {
        return $this->batchId === null ? null : SurveyImportBatch::query()->find($this->batchId);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function rowsWith(string $status): array
    {
        return array_values(array_filter($this->result['rows'] ?? [], static fn (array $row): bool => $row['status'] === $status));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('legacyImport')->label('Import data lama')->color('gray')->icon('heroicon-o-archive-box')
                ->tooltip('Untuk file dari Google Form versi lama')
                ->url(SurveySubmissionResource::getUrl('import')),
        ];
    }
}
