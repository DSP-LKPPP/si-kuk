<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyForms\Tables;

use App\Enums\Assessment\TukType;
use App\Filament\Resources\SurveyForms\Pages\ListSurveyForms;
use App\Filament\Resources\SurveyForms\SurveyFormResource;
use App\Models\QuestionnaireLevel;
use App\Models\SurveyForm;
use App\Support\RespondentType;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SurveyFormTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading(fn (ListSurveyForms $livewire): string => $livewire->getContextualTableHeading())
            ->description(fn (ListSurveyForms $livewire): string => $livewire->getContextualTableDescription())
            ->recordUrl(fn (SurveyForm $record): string => SurveyFormResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('name')
                    ->label('Nama form')
                    ->searchable()
                    ->sortable()
                    ->width('14rem')
                    ->limit(30)
                    ->tooltip(fn (SurveyForm $record): ?string => mb_strlen($record->name) > 30 || mb_strlen((string) $record->description) > 42
                        ? trim($record->name."\n".(string) $record->description)
                        : null)
                    ->description(fn (SurveyForm $record): ?string => filled($record->description) ? str($record->description)->limit(42)->toString() : null),
                TextColumn::make('assessmentSession.name')
                    ->label('Program')
                    ->placeholder('Template master')
                    ->searchable()
                    ->sortable()
                    ->width('14rem')
                    ->limit(24)
                    ->tooltip(fn (TextColumn $column): ?string => mb_strlen((string) $column->getState()) > 24 ? (string) $column->getState() : null)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('audience')
                    ->label('Pengisi / Akses')
                    ->width('8rem')
                    ->formatStateUsing(fn (?string $state): string => RespondentType::isValid($state) ? RespondentType::label($state) : ucfirst((string) $state))
                    ->badge()
                    ->description(fn (SurveyForm $record): string => $record->is_active ? 'Akses aktif' : 'Akses nonaktif')
                    ->toggleable(),
                TextColumn::make('usage')
                    ->label('Dipakai untuk')
                    ->width('13rem')
                    ->state(fn (SurveyForm $record): string => $record->usageLabel())
                    ->wrap(),
                TextColumn::make('latest_version_status')
                    ->label('Versi / Publikasi')
                    ->width('12rem')
                    ->state(function (SurveyForm $record): string {
                        $latest = $record->versions()->orderByDesc('version')->first();
                        if (! $latest) {
                            return 'Belum dibuat';
                        }

                        $statusText = match ($latest->status) {
                            'published' => 'Dipublikasikan',
                            'draft' => 'Draf (Belum Dipublikasikan)',
                            'archived' => 'Diarsipkan',
                            default => ucfirst((string) $latest->status),
                        };

                        return "Versi #{$latest->version} · {$statusText}";
                    })
                    ->description(function (SurveyForm $record): ?string {
                        $latest = $record->versions()->orderByDesc('version')->first();
                        if (! $latest) {
                            return null;
                        }

                        if ($latest->status === 'draft') {
                            $published = $record->versions()->where('status', 'published')->orderByDesc('version')->first();

                            return $published
                                ? str("Versi #{$published->version} masih tayang aktif · Draf #{$latest->version} menunggu publikasi")->limit(32)->toString()
                                : 'Draf belum pernah dipublikasikan';
                        }

                        return filled($latest->change_summary) ? str($latest->change_summary)->limit(32)->toString() : null;
                    })
                    ->limit(26)
                    ->tooltip(fn (TextColumn $column): ?string => mb_strlen((string) $column->getState()) > 26 ? (string) $column->getState() : null)
                    ->badge()
                    ->color(fn (string $state): string => match (true) {
                        str_contains($state, 'Dipublikasikan') && ! str_contains($state, 'Belum') => 'success',
                        str_contains($state, 'Draf') => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->width('10rem')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Terakhir diubah')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->width('10rem')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->deferColumnManager(false)
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['questionnaireLevel', 'clusterScheme.level', 'assessmentSession']))
            ->filters([
                SelectFilter::make('questionnaire_level_id')
                    ->label('Level')
                    ->options(fn (): array => QuestionnaireLevel::query()->orderBy('sort_order')->get()
                        ->mapWithKeys(fn (QuestionnaireLevel $level): array => [$level->id => $level->shortName()])->all()),
                SelectFilter::make('tuk_types')
                    ->label('Jenis TUK')
                    ->options(TukType::options())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $forms, string $tuk): Builder => $forms->where(fn (Builder $match): Builder => $match
                            ->where(fn (Builder $general): Builder => $general->whereNull('assessment_session_id')->whereNull('tuk_types'))
                            ->orWhereJsonContains('tuk_types', $tuk)
                            ->orWhereRelation('assessmentSession', 'delivery_mode', $tuk)),
                    )),
                SelectFilter::make('audience')
                    ->label('Pengisi')
                    ->options(RespondentType::LABELS),
                TernaryFilter::make('is_active')
                    ->label('Akses responden')
                    ->placeholder('Semua status')
                    ->trueLabel('Aktif')
                    ->falseLabel('Nonaktif'),
                SelectFilter::make('assessment_session_id')
                    ->label('Program')
                    ->relationship('assessmentSession', 'name')
                    ->searchable(),
                Filter::make('created_at')
                    ->label('Tanggal dibuat')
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
            ->defaultSort('updated_at', 'desc')
            ->headerActions([
                Action::make('table_guide')
                    ->label('Panduan')
                    ->icon('heroicon-o-information-circle')
                    ->iconButton()
                    ->color('info')
                    ->tooltip('Lihat panduan tabel')
                    ->modalHeading('Panduan Template Form')
                    ->modalDescription('Setiap baris mewakili satu template form. Nama dan deskripsi template ditampilkan ringkas; arahkan kursor untuk melihat teks lengkap. Gunakan pencarian atau Filter untuk menyaring berdasarkan pengisi, status akses, program, dan tanggal pembuatan. Tanggal mulai saja mencakup hingga hari ini, sedangkan tanggal selesai saja mencakup seluruh tanggal sebelumnya. Kolom tanggal tambahan dapat ditampilkan melalui Pilih kolom.')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->action(fn () => null),
            ])
            ->recordActions([
                EditAction::make()->label('Ubah'),
                ActionGroup::make([
                    Action::make('demo')
                        ->label('Demo')
                        ->icon('heroicon-o-play')
                        ->color('gray')
                        ->tooltip('Coba isi kuesioner seperti responden. Jawaban tidak disimpan.')
                        ->url(fn (SurveyForm $record): string => route('admin.survey-forms.demo', ['surveyForm' => $record]))
                        ->openUrlInNewTab(),
                    SurveyFormResource::googleFormAction(),
                ])->tooltip('Demo dan Google Form'),
            ]);
    }
}
