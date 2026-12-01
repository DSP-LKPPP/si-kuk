<?php

declare(strict_types=1);

namespace App\Filament\Resources\ApiRequestLogs\Tables;

use App\Integrations\Monitoring\Models\ApiProvider;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ApiRequestLogTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('requested_at')
                    ->label('Waktu')
                    ->dateTime('d M Y, H:i:s')
                    ->sortable(),
                TextColumn::make('provider.name')
                    ->label('Penyedia API')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('http_method')
                    ->label('Metode')
                    ->badge(),
                TextColumn::make('endpoint')
                    ->label('Endpoint')
                    ->searchable()
                    ->copyable()
                    ->wrap(),
                TextColumn::make('status_code')
                    ->label('HTTP')
                    ->badge()
                    ->placeholder('—')
                    ->color(fn (?int $state): string => match (true) {
                        $state === null => 'gray',
                        $state >= 200 && $state < 300 => 'success',
                        default => 'danger',
                    }),
                TextColumn::make('outcome')
                    ->label('Hasil')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'success' ? 'Berhasil' : 'Gagal')
                    ->color(fn (string $state): string => $state === 'success' ? 'success' : 'danger'),
                TextColumn::make('duration_ms')
                    ->label('Durasi')
                    ->numeric()
                    ->suffix(' ms')
                    ->sortable(),
                TextColumn::make('error_type')
                    ->label('Jenis error')
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('provider_id')
                    ->label('Penyedia API')
                    ->options(fn (): array => ApiProvider::query()->orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('outcome')
                    ->label('Hasil')
                    ->options([
                        'success' => 'Berhasil',
                        'failed' => 'Gagal',
                    ]),
            ])
            ->defaultSort('requested_at', 'desc')
            ->paginationPageOptions([10, 25, 50]);
    }
}
