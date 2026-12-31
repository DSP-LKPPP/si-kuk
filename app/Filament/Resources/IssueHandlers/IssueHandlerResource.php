<?php

declare(strict_types=1);

namespace App\Filament\Resources\IssueHandlers;

use App\Filament\Resources\AssessmentSessions\AssessmentSessionResource;
use App\Filament\Resources\IssueHandlers\Pages\ManageIssueHandlers;
use App\Models\IssueHandler;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class IssueHandlerResource extends Resource
{
    protected static ?string $model = IssueHandler::class;

    protected static ?string $navigationLabel = 'Tim Penanganan Kendala';

    protected static ?string $modelLabel = 'Petugas Kendala';

    protected static ?string $pluralModelLabel = 'Tim Penanganan Kendala';

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|\UnitEnum|null $navigationGroup = 'Ujian';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool
    {
        return AssessmentSessionResource::canViewAny();
    }

    public static function canCreate(): bool
    {
        return (bool) auth()->user()?->can('Update:AssessmentSession');
    }

    public static function canEdit(Model $record): bool
    {
        return self::canCreate();
    }

    /**
     * Petugas yang punya riwayat kendala digabungkan, bukan dihapus, agar riwayatnya tidak hilang.
     */
    public static function canDelete(Model $record): bool
    {
        return self::canCreate() && $record instanceof IssueHandler && ! $record->issues()->exists();
    }

    /**
     * whereHas ikut menerapkan batas level pengelola yang ada di AssessmentSession.
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('user.roles')
            ->withCount(['issues' => fn (Builder $issues): Builder => $issues->whereHas('assessmentSession')])
            ->withMax(['issues' => fn (Builder $issues): Builder => $issues->whereHas('assessmentSession')], 'reported_at');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextInput::make('name')->label('Nama petugas atau tim')->required()->maxLength(191)
                ->helperText('Nama lama tetap dikenali kalau diketik lagi di kuesioner.'),
            Toggle::make('is_selectable')->label('Tampilkan sebagai pilihan di kuesioner')
                ->helperText('Muncul di semua ujian TUK Sewaktu Tersebar. Nama yang diketik responden tidak ditampilkan ke responden lain sebelum ini dinyalakan.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->sortable()->weight('bold')
                    ->description(fn (IssueHandler $record): ?string => $record->aliases ? 'Juga ditulis: '.implode(', ', $record->aliases) : null)
                    ->wrap(),
                TextColumn::make('user.name')->label('Akun')->searchable()->placeholder('Belum ditautkan')
                    ->description(fn (IssueHandler $record): ?string => $record->user?->email),
                TextColumn::make('issues_count')->label('Jumlah Kendala')->badge()->sortable(),
                TextColumn::make('issues_max_reported_at')->label('Terakhir Menangani')->dateTime('d M Y')->sortable()->placeholder('—'),
                ToggleColumn::make('is_selectable')->label('Pilihan di Kuesioner')->disabled(fn (): bool => ! self::canCreate()),
            ])
            ->filters([
                TernaryFilter::make('user_id')->label('Akun')->nullable()
                    ->placeholder('Semua')->trueLabel('Sudah ditautkan')->falseLabel('Belum ditautkan'),
            ])
            ->recordActions([
                self::linkAction(),
                ActionGroup::make([
                    Action::make('history')->label('Lihat kendala')->icon('heroicon-o-clock')
                        ->modalHeading(fn (IssueHandler $record): string => "Kendala yang ditangani {$record->name}")
                        ->modalContent(fn (IssueHandler $record): View => view('filament.resources.issue-handlers.history', [
                            'issues' => $record->issues()->whereHas('assessmentSession')->with('assessmentSession')->latest('reported_at')->limit(50)->get(),
                        ]))
                        ->modalWidth(Width::ThreeExtraLarge)->modalSubmitAction(false)->modalCancelActionLabel('Tutup'),
                    EditAction::make()->label('Ubah')->modalWidth(Width::Large),
                    self::mergeAction(),
                    Action::make('unlinkAccount')->label('Lepas akun')->icon('heroicon-o-link-slash')->color('gray')
                        ->visible(fn (IssueHandler $record): bool => $record->user_id !== null && self::canEdit($record))
                        ->requiresConfirmation()
                        ->action(fn (IssueHandler $record): bool => $record->update(['user_id' => null]))
                        ->successNotificationTitle('Akun dilepas'),
                    DeleteAction::make()->label('Hapus'),
                ]),
            ])
            ->defaultSort('issues_count', 'desc')
            ->emptyStateHeading('Belum ada petugas kendala')
            ->emptyStateDescription('Nama masuk otomatis saat responden melaporkan kendala, atau tambahkan sendiri.');
    }

    private static function linkAction(): Action
    {
        return Action::make('linkAccount')->label('Tautkan akun')->icon('heroicon-o-link')
            ->visible(fn (IssueHandler $record): bool => $record->user_id === null && self::canEdit($record))
            ->modalWidth(Width::Large)
            ->modalDescription('Nama yang tampil akan mengikuti nama akunnya. Tautan ini hanya untuk pencatatan dan tidak memberi hak akses.')
            ->modalSubmitActionLabel('Tautkan')
            ->schema([
                Select::make('user_id')->label('Akun')->required()->searchable()
                    ->placeholder('Cari nama atau email')
                    ->getSearchResultsUsing(fn (string $search): array => self::accountOptions($search))
                    ->options(fn (IssueHandler $record): array => self::accountOptions($record->name))
                    ->getOptionLabelUsing(fn (int|string|null $value): ?string => User::query()->find($value)?->name)
                    ->helperText('Akun yang sudah tertaut ke petugas lain tidak muncul. Kalau orangnya sama, pakai "Gabungkan".'),
            ])
            ->action(fn (IssueHandler $record, array $data) => $record->linkTo(User::query()->whereNotIn('id', self::linkedUserIds())->findOrFail($data['user_id'])))
            ->successNotificationTitle('Akun ditautkan');
    }

    private static function mergeAction(): Action
    {
        return Action::make('merge')->label('Gabungkan')->icon('heroicon-o-arrows-pointing-in')->color('gray')
            ->visible(fn (IssueHandler $record): bool => self::canEdit($record))
            ->modalWidth(Width::Large)
            ->modalHeading(fn (IssueHandler $record): string => "Gabungkan {$record->name}")
            ->modalDescription('Pakai ini kalau orangnya sama tetapi namanya ditulis berbeda. Semua kendalanya dipindahkan dan tidak bisa dipisahkan lagi.')
            ->modalSubmitActionLabel('Gabungkan')
            ->schema([
                Select::make('target_id')->label('Gabungkan ke')->required()->searchable()->preload()
                    ->options(fn (IssueHandler $record): array => IssueHandler::query()->whereKeyNot($record->getKey())
                        // Dua akun yang berbeda berarti dua orang yang berbeda.
                        ->when($record->user_id !== null, fn (Builder $handlers): Builder => $handlers->whereNull('user_id'))
                        ->orderBy('name')->pluck('name', 'id')->all()),
            ])
            ->action(fn (IssueHandler $record, array $data) => $record->mergeInto(IssueHandler::query()->findOrFail($data['target_id'])))
            ->successNotificationTitle('Petugas digabungkan');
    }

    /**
     * @return array<int, string>
     */
    private static function accountOptions(string $search): array
    {
        return User::query()
            ->whereNotIn('id', self::linkedUserIds())
            ->where(fn (Builder $users): Builder => $users->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
            ->with('roles')->orderBy('name')->limit(50)->get()
            ->mapWithKeys(fn (User $user): array => [$user->id => "{$user->name} · {$user->email}".($user->roles->isNotEmpty() ? ' · '.$user->roles->pluck('name')->implode(', ') : '')])
            ->all();
    }

    private static function linkedUserIds(): \Closure
    {
        return fn ($query) => $query->select('user_id')->from('issue_handlers')->whereNotNull('user_id');
    }

    public static function getPages(): array
    {
        return ['index' => ManageIssueHandlers::route('/')];
    }
}
