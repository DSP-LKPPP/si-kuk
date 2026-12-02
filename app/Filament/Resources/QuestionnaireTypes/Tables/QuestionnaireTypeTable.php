<?php

declare(strict_types=1);

namespace App\Filament\Resources\QuestionnaireTypes\Tables;

use App\Filament\Resources\QuestionnaireTypes\Pages\ListQuestionnaireTypes;
use App\Models\QuestionnaireType;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class QuestionnaireTypeTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading(fn (ListQuestionnaireTypes $livewire): string => $livewire->getContextualTableHeading())
            ->description(fn (ListQuestionnaireTypes $livewire): string => $livewire->getContextualTableDescription())
            ->columns([
                TextColumn::make('name')
                    ->label('Jenis Kuesioner')
                    ->searchable(['name', 'description'])
                    ->sortable()
                    ->width('18rem')
                    ->limit(32)
                    ->tooltip(fn (QuestionnaireType $record): ?string => mb_strlen($record->name) > 32 || mb_strlen((string) $record->description) > 44
                        ? trim($record->name."\n".(string) $record->description)
                        : null)
                    ->description(fn (QuestionnaireType $record): ?string => filled($record->description) ? str($record->description)->limit(44)->toString() : null),
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->width('11rem')
                    ->limit(20)
                    ->tooltip(fn (TextColumn $column): ?string => mb_strlen((string) $column->getState()) > 20 ? (string) $column->getState() : null),
                TextColumn::make('is_active')
                    ->label('Status')
                    ->width('7rem')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->width('10rem')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->deferColumnManager(false)
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Status')
                    ->placeholder('Semua status')
                    ->trueLabel('Aktif')
                    ->falseLabel('Nonaktif'),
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
            ->headerActions([
                Action::make('table_guide')
                    ->label('Panduan')
                    ->icon('heroicon-o-information-circle')
                    ->iconButton()
                    ->color('info')
                    ->tooltip('Lihat panduan tabel')
                    ->modalHeading('Panduan Jenis Kuesioner')
                    ->modalDescription('Setiap baris mewakili satu jenis kuesioner. Nama dan deskripsi ditampilkan ringkas; arahkan kursor untuk teks lengkap. Jenis yang nonaktif tidak tersedia untuk Program Ujian baru. Gunakan pencarian atau Filter untuk menyaring status dan tanggal pembuatan.')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->action(fn () => null),
            ])
            ->recordActions([
                EditAction::make()->label('Ubah'),
            ]);
    }
}
