<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyFormActivityLogs\Tables;

use App\Filament\Resources\SurveyFormActivityLogs\Pages\ListSurveyFormActivityLogs;
use App\Models\SurveyFormActivityLog;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SurveyFormActivityLogTable
{
    private const EVENT_LABELS = [
        'surveyform_created' => 'Template dibuat',
        'surveyform_updated' => 'Template diubah',
        'surveyform_deleted' => 'Template dihapus',
        'draft_saved' => 'Draf disimpan',
        'version_published' => 'Versi dipublikasikan',
        'surveyformversion_created' => 'Versi dibuat',
        'surveyformversion_updated' => 'Versi diubah',
        'surveyformversion_deleted' => 'Versi dihapus',
        'surveysection_created' => 'Bagian ditambahkan',
        'surveysection_updated' => 'Bagian diubah',
        'surveysection_deleted' => 'Bagian dihapus',
        'surveyquestion_created' => 'Pertanyaan ditambahkan',
        'surveyquestion_updated' => 'Pertanyaan diubah',
        'surveyquestion_deleted' => 'Pertanyaan dihapus',
        'surveyoption_created' => 'Pilihan ditambahkan',
        'surveyoption_updated' => 'Pilihan diubah',
        'surveyoption_deleted' => 'Pilihan dihapus',
    ];

    public static function configure(Table $table, bool $includeTemplateColumn = true): Table
    {
        $columns = [
            TextColumn::make('created_at')
                ->label('Waktu')
                ->dateTime('d M Y, H:i')
                ->sortable()
                ->width('13rem'),
            TextColumn::make('event')
                ->label('Aktivitas')
                ->badge()
                ->formatStateUsing(fn (string $state): string => self::eventLabel($state))
                ->description(fn (SurveyFormActivityLog $record): string => str($record->summary)->limit(72)->toString())
                ->tooltip(fn (SurveyFormActivityLog $record): ?string => mb_strlen($record->summary) > 72 ? $record->summary : null)
                ->searchable(['event', 'summary'])
                ->width('22rem'),
            TextColumn::make('actor_name')
                ->label('Pelaku')
                ->description(fn (SurveyFormActivityLog $record): string => $record->actor_role ?: 'Sistem')
                ->limit(28)
                ->tooltip(fn (SurveyFormActivityLog $record): ?string => mb_strlen($record->actor_name) > 28 ? $record->actor_name : null)
                ->searchable()
                ->width('15rem'),
            TextColumn::make('version')
                ->label('Versi')
                ->formatStateUsing(fn (?int $state): string => $state ? '#'.$state : '—')
                ->width('5rem'),
        ];

        if ($includeTemplateColumn) {
            array_splice($columns, 1, 0, [
                TextColumn::make('survey_form_name')
                    ->label('Template')
                    ->weight('bold')
                    ->limit(34)
                    ->tooltip(fn (SurveyFormActivityLog $record): ?string => mb_strlen($record->survey_form_name) > 34 ? $record->survey_form_name : null)
                    ->description(fn (SurveyFormActivityLog $record): string => $record->assessmentSession?->name ?: 'Template master')
                    ->searchable()
                    ->width('19rem'),
            ]);
        }

        $heading = $includeTemplateColumn
            ? fn (ListSurveyFormActivityLogs $livewire): string => $livewire->getContextualTableHeading()
            : 'Riwayat Perubahan';
        $description = $includeTemplateColumn
            ? fn (ListSurveyFormActivityLogs $livewire): string => $livewire->getContextualTableDescription()
            : 'Riwayat perubahan pada template ini, termasuk penyimpanan draf dan publikasi.';

        return $table
            ->heading($heading)
            ->description($description)
            ->columns($columns)
            ->filters([
                SelectFilter::make('event')
                    ->label('Aktivitas')
                    ->options(self::EVENT_LABELS)
                    ->searchable(),
                SelectFilter::make('actor_role')
                    ->label('Peran pelaku')
                    ->options([
                        'admin' => 'Admin',
                        'super_admin' => 'Super Admin',
                        'pengawas' => 'Pengawas',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $role = $data['value'] ?? null;

                        return filled($role)
                            ? $query->where('actor_role', 'like', '%'.$role.'%')
                            : $query;
                    }),
                Filter::make('created_at')
                    ->label('Tanggal aktivitas')
                    ->schema([
                        DatePicker::make('from')
                            ->label('Dari tanggal')
                            ->native(false),
                        DatePicker::make('until')
                            ->label('Sampai tanggal')
                            ->native(false)
                            ->afterOrEqual('from'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $startDate = $data['from'] ?? null;
                        $endDate = $data['until'] ?? null;

                        if (filled($startDate)) {
                            $query->whereDate('created_at', '>=', $startDate);
                        }

                        if (filled($endDate)) {
                            $query->whereDate('created_at', '<=', $endDate);
                        } elseif (filled($startDate)) {
                            $query->whereDate('created_at', '<=', now()->toDateString());
                        }

                        return $query;
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];

                        if (filled($data['from'] ?? null)) {
                            $indicators[] = Indicator::make(
                                'Dari tanggal: '.Carbon::parse((string) $data['from'])->translatedFormat('d M Y'),
                            )->removeField('from');
                        }

                        if (filled($data['until'] ?? null)) {
                            $indicators[] = Indicator::make(
                                'Sampai tanggal: '.Carbon::parse((string) $data['until'])->translatedFormat('d M Y'),
                            )->removeField('until');
                        }

                        return $indicators;
                    }),
            ], layout: FiltersLayout::Dropdown)
            ->filtersFormWidth('md')
            ->filtersFormMaxHeight('min(60vh, 400px)')
            ->filtersTriggerAction(fn (Action $action): Action => $action->button()->label('Filter'))
            ->headerActions([
                Action::make('table_guide')
                    ->label('Panduan')
                    ->icon('heroicon-o-information-circle')
                    ->iconButton()
                    ->color('info')
                    ->tooltip('Panduan penggunaan tabel')
                    ->modalHeading('Panduan Riwayat Perubahan Template')
                    ->modalDescription('Setiap baris mencatat satu perubahan pada template. Cari berdasarkan aktivitas, ringkasan, atau pelaku. Filter lanjutan dapat menyaring jenis aktivitas, peran pelaku, dan rentang tanggal; tanggal mulai saja mencakup sampai hari ini, sedangkan tanggal selesai saja mencakup seluruh tanggal sebelumnya. Klik Detail untuk membaca informasi lengkap.')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->action(fn () => null),
            ])
            ->recordActions([
                Action::make('details')
                    ->label('Detail')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->modalHeading(fn (SurveyFormActivityLog $record): string => str($record->summary)->limit(90)->toString())
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->modalContent(fn (SurveyFormActivityLog $record) => view(
                        'filament.resources.survey-forms.partials.activity-log-entry',
                        ['activityLog' => $record],
                    )),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginationPageOptions([10, 25, 50]);
    }

    public static function activeFilterLabels(?array $tableFilters): array
    {
        $tableFilters ??= [];
        $labels = [];
        $event = $tableFilters['event']['value'] ?? null;
        $role = $tableFilters['actor_role']['value'] ?? null;
        $startDate = $tableFilters['created_at']['from'] ?? null;
        $endDate = $tableFilters['created_at']['until'] ?? null;

        if (filled($event)) {
            $labels[] = 'Aktivitas: '.self::eventLabel((string) $event);
        }

        if (filled($role)) {
            $labels[] = 'Peran: '.match ($role) {
                'admin' => 'Admin',
                'super_admin' => 'Super Admin',
                'pengawas' => 'Pengawas',
                default => (string) $role,
            };
        }

        if (filled($startDate)) {
            $labels[] = 'Dari: '.Carbon::parse((string) $startDate)->translatedFormat('d M Y');
        }

        if (filled($endDate)) {
            $labels[] = 'Sampai: '.Carbon::parse((string) $endDate)->translatedFormat('d M Y');
        }

        return $labels;
    }

    public static function hasActiveFilters(?array $tableFilters, ?string $tableSearch): bool
    {
        return filled($tableSearch) || self::activeFilterLabels($tableFilters) !== [];
    }

    public static function eventLabel(string $event): string
    {
        return self::EVENT_LABELS[$event] ?? ucfirst(str_replace('_', ' ', $event));
    }
}
