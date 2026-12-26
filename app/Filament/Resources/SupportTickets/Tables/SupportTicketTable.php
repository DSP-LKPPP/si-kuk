<?php

declare(strict_types=1);

namespace App\Filament\Resources\SupportTickets\Tables;

use App\Enums\Support\SupportTicketArea;
use App\Enums\Support\SupportTicketCategory;
use App\Enums\Support\SupportTicketStatus;
use App\Models\SupportTicket;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SupportTicketTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading('Laporan Pengguna')
            ->description('Bug, masalah, dan usulan inovasi yang dikirim pengguna dari menu Bantuan.')
            ->columns([
                TextColumn::make('subject')
                    ->label('Laporan')
                    ->searchable(['subject', 'message'])
                    ->limit(48)
                    ->tooltip(fn (SupportTicket $record): string => $record->subject)
                    ->description(fn (SupportTicket $record): string => str($record->message)->squish()->limit(70)->toString()),
                TextColumn::make('category')->label('Jenis')->badge(),
                TextColumn::make('area')->label('Bagian portal')->placeholder('—')->toggleable(),
                TextColumn::make('status')->label('Status')->badge(),
                TextColumn::make('user.name')
                    ->label('Pelapor')
                    ->searchable()
                    ->placeholder('Akun sudah dihapus')
                    ->description(fn (SupportTicket $record): ?string => $record->user?->email),
                TextColumn::make('created_at')->label('Dikirim')->dateTime('d M Y, H:i')->sortable(),
                TextColumn::make('handler.name')
                    ->label('Ditangani oleh')
                    ->placeholder('Belum ditangani')
                    ->description(fn (SupportTicket $record): ?string => $record->handled_at?->translatedFormat('d M Y, H:i'))
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('category')->label('Jenis')->options(SupportTicketCategory::class),
                SelectFilter::make('area')->label('Bagian portal')->options(SupportTicketArea::class),
                SelectFilter::make('status')->label('Status')->options(SupportTicketStatus::class),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Tindak lanjuti')
                    ->modalHeading('Tindak lanjuti laporan')
                    ->mutateDataUsing(fn (array $data): array => [
                        ...$data,
                        'handled_by' => auth()->id(),
                        'handled_at' => now(),
                    ]),
            ])
            ->emptyStateHeading('Belum ada laporan')
            ->emptyStateDescription('Laporan yang dikirim pengguna akan muncul di sini.');
    }
}
