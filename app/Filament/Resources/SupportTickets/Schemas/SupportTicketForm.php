<?php

declare(strict_types=1);

namespace App\Filament\Resources\SupportTickets\Schemas;

use App\Enums\Support\SupportTicketCategory;
use App\Enums\Support\SupportTicketStatus;
use App\Models\SupportTicket;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class SupportTicketForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('user.name')->label('Pelapor')->placeholder('Akun sudah dihapus'),
            TextEntry::make('user.email')->label('Email')->placeholder('—')->copyable(),
            TextEntry::make('category')->label('Jenis')->badge(),
            TextEntry::make('created_at')->label('Dikirim')->dateTime('d M Y, H:i'),
            TextEntry::make('area')->label('Bagian portal')->placeholder('Tidak disebutkan')->columnSpanFull(),
            TextEntry::make('subject')->label('Judul')->columnSpanFull(),
            TextEntry::make('message')
                ->label('Penjelasan')
                ->extraAttributes(['style' => 'white-space: pre-line'])
                ->columnSpanFull(),
            ...self::detailEntries(),
            Select::make('status')
                ->label('Status')
                ->options(SupportTicketStatus::class)
                ->native(false)
                ->required()
                ->columnSpanFull(),
            Textarea::make('admin_response')
                ->label('Tanggapan untuk pelapor')
                ->placeholder('Jelaskan tindak lanjut atau solusinya.')
                ->helperText('Tanggapan ini dapat dibaca pelapor di menu Bantuan.')
                ->rows(4)
                ->maxLength(5000)
                ->columnSpanFull(),
        ])->columns(2);
    }

    /**
     * @return list<TextEntry>
     */
    private static function detailEntries(): array
    {
        $labels = collect(SupportTicketCategory::cases())
            ->flatMap(fn (SupportTicketCategory $category): array => array_map(
                fn (array $field): string => $field['label'],
                $category->detailFields(),
            ))
            ->put('browser', 'Peramban pelapor');

        return $labels
            ->map(fn (string $label, string $key): TextEntry => TextEntry::make("details.{$key}")
                ->label($label)
                ->extraAttributes(['style' => 'white-space: pre-line'])
                ->visible(fn (?SupportTicket $record): bool => filled($record?->details[$key] ?? null))
                ->columnSpanFull())
            ->values()
            ->all();
    }
}
