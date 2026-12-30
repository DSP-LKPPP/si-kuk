<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessionMembers\Tables;

use App\Models\AssessmentSessionMember;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AssessmentSessionMembersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->checkIfRecordIsSelectableUsing(fn (AssessmentSessionMember $record): bool => ! $record->isManagedByMetabase())
            ->columns([
                TextColumn::make('full_name')
                    ->label('Nama Peserta')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('identity_number')
                    ->label('NIK / NIP')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('assessmentSession.name')
                    ->label('Pelaksanaan Ujian')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Akun')
                    ->badge()
                    ->color(fn (?string $state): string => $state ? 'success' : 'gray')
                    ->formatStateUsing(fn (?string $state): string => $state ? 'Terhubung' : 'Tanpa akun')
                    ->placeholder('Tanpa akun'),
                TextColumn::make('attendance_status')
                    ->label('Kehadiran')
                    ->badge()
                    ->placeholder('Belum dicatat')
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label('Terdaftar')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('assessment_session_id')
                    ->label('Pelaksanaan Ujian')
                    ->relationship('assessmentSession', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
