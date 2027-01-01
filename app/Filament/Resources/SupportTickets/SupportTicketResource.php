<?php

declare(strict_types=1);

namespace App\Filament\Resources\SupportTickets;

use App\Enums\Support\SupportTicketStatus;
use App\Filament\Resources\SupportTickets\Pages\ManageSupportTickets;
use App\Filament\Resources\SupportTickets\Schemas\SupportTicketForm;
use App\Filament\Resources\SupportTickets\Tables\SupportTicketTable;
use App\Models\SupportTicket;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SupportTicketResource extends Resource
{
    protected static ?string $model = SupportTicket::class;

    protected static ?string $navigationLabel = 'Laporan Pengguna';

    protected static ?string $modelLabel = 'Laporan Pengguna';

    protected static ?string $pluralModelLabel = 'Laporan Pengguna';

    protected static string|\UnitEnum|null $navigationGroup = 'Kuesioner';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-lifebuoy';

    protected static ?int $navigationSort = 5;

    public static function getNavigationBadge(): ?string
    {
        $newTicketCount = SupportTicket::query()->where('status', SupportTicketStatus::New)->count();

        return $newTicketCount > 0 ? (string) $newTicketCount : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Laporan baru';
    }

    public static function form(Schema $schema): Schema
    {
        return SupportTicketForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SupportTicketTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['user', 'handler']);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSupportTickets::route('/')];
    }
}
