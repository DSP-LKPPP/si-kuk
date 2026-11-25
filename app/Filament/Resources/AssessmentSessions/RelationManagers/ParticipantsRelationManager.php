<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\RelationManagers;

use App\Models\AssessmentSessionMember;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ParticipantsRelationManager extends RelationManager
{
    protected static string $relationship = 'participantMembers';

    protected static ?string $title = 'Daftar Peserta';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-user-group';

    protected static ?string $recordTitleAttribute = 'full_name';

    public static function getBadge(Model $ownerRecord, string $pageClass): ?string
    {
        return (string) $ownerRecord->participantMembers()->count();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('full_name')
                ->label('Nama Lengkap')
                ->required()
                ->maxLength(255),
            TextInput::make('identity_number')
                ->label('NIK / NIP')
                ->maxLength(60),
            TextInput::make('email')
                ->label('Email')
                ->email()
                ->maxLength(255),
            TextInput::make('attendance_status')
                ->label('Status Kehadiran')
                ->maxLength(30)
                ->placeholder('Contoh: terdaftar, hadir, tidak hadir'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Daftar Peserta Terdaftar')
            ->description('Kelola peserta ujian, termasuk peserta yang belum memiliki akun. Respons kuesioner tersedia pada tab Respon Peserta.')
            ->modifyQueryUsing(fn ($query) => $query->with('user'))
            ->columns([
                TextColumn::make('full_name')
                    ->label('Nama Peserta')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('identity_number')
                    ->label('NIK / NIP')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('user.name')
                    ->label('Akun')
                    ->badge()
                    ->color(fn (?string $state): string => $state ? 'success' : 'gray')
                    ->formatStateUsing(fn (?string $state): string => $state ? 'Terhubung' : 'Tanpa akun')
                    ->placeholder('Tanpa akun'),
                TextColumn::make('attendance_status')
                    ->label('Kehadiran')
                    ->badge()
                    ->placeholder('Belum dicatat'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Peserta')
                    ->icon('heroicon-o-user-plus')
                    ->mutateDataUsing(fn (array $data): array => [
                        ...$data,
                        'role' => 'peserta',
                        'assigned_by' => auth()->id(),
                    ])
                    ->after(function (AssessmentSessionMember $record): void {
                        Notification::make()
                            ->title('Peserta berhasil ditambahkan')
                            ->body($record->full_name.' tercatat pada sesi ini. Akun tidak diwajibkan.')
                            ->success()
                            ->send();
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('full_name');
    }
}
