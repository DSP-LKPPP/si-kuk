<?php

declare(strict_types=1);

namespace App\Filament\Resources\LoginCodes;

use App\Filament\Resources\LoginCodes\Actions\IssueLoginCodeAction;
use App\Filament\Resources\LoginCodes\Pages\ManageLoginCodes;
use App\Models\LoginCode;
use App\Models\LoginCodeRequest;
use App\Services\LoginCodeService;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class LoginCodeResource extends Resource
{
    protected static ?string $model = LoginCode::class;

    protected static ?string $navigationLabel = 'Kode Masuk';

    protected static ?string $modelLabel = 'Kode Masuk';

    protected static ?string $pluralModelLabel = 'Kode Masuk';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengguna & Akses';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-key';

    protected static ?int $navigationSort = 2;

    /**
     * Setara dengan mengganti password pengguna, jadi memakai izin yang sama.
     */
    public static function canViewAny(): bool
    {
        return (bool) Auth::user()?->can('Update:User');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $openCount = LoginCodeRequest::query()->pending()->count() + LoginCode::query()->needsReplacement()->count();

        return $openCount > 0 ? (string) $openCount : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): string
    {
        return 'Permintaan kode, atau kode hangus karena salah '.LoginCodeService::MAX_ATTEMPTS.' kali';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['user.roles', 'creator'])->withLatestId();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('email')->label('Untuk')->searchable()->weight('bold')
                    ->description(fn (LoginCode $record): string => $record->user->name ?? 'Belum punya akun saat kode dibuat'),
                TextColumn::make('status')->label('Status')->badge()
                    ->state(fn (LoginCode $record) => $record->status()),
                ViewColumn::make('code')->label('Kode')->view('filament.resources.login-codes.tables.code'),
                ViewColumn::make('time_left')->label('Sisa waktu')->view('filament.resources.login-codes.tables.time-left'),
                TextColumn::make('failed_attempts')->label('Salah')
                    ->formatStateUsing(fn (int $state): string => $state.' dari '.LoginCodeService::MAX_ATTEMPTS)
                    ->description(fn (LoginCode $record): ?string => $record->last_ip !== null ? 'IP '.$record->last_ip : null),
                TextColumn::make('created_at')->label('Dibuat')->dateTime('d M Y, H:i')->sortable()
                    ->description(fn (LoginCode $record): ?string => $record->creator !== null ? 'Oleh '.$record->creator->name : null),
                TextColumn::make('expires_at')->label('Berlaku sampai')->dateTime('H:i')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('needs_replacement')->label('Hangus, belum dibuatkan kode baru')->toggle()
                    ->query(fn (Builder $query): Builder => $query->needsReplacement()),
            ])
            ->recordActions([IssueLoginCodeAction::forLoginCode()])
            ->defaultSort('id', 'desc')
            ->poll('5s')
            ->emptyStateIcon('heroicon-o-key')
            ->emptyStateHeading('Belum ada kode')
            ->emptyStateDescription('Buat kode saat pengguna perlu masuk tetapi email tidak bisa dikirim.');
    }

    public static function getPages(): array
    {
        return ['index' => ManageLoginCodes::route('/')];
    }
}
