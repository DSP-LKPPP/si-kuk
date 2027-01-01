<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Tables;

use App\Filament\Resources\LoginCodes\Actions\IssueLoginCodeAction;
use App\Filament\Resources\Users\Actions\SyncFromMetabaseAction;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use App\Services\AccountLinkingService;
use App\Support\IdentityNumberDisplay;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;

class UserTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->heading(fn (ListUsers $livewire): string => $livewire->getContextualTableHeading())
            ->description(fn (ListUsers $livewire): string => $livewire->getContextualTableDescription())
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount('submissions')->with(['roles', 'metabaseMapping']))
            ->columns([
                TextColumn::make('name')
                    ->label('Pengguna')
                    ->searchable(['name', 'email'])
                    ->sortable()
                    ->weight('bold')
                    ->width('14rem')
                    ->limit(28)
                    ->tooltip(fn (User $record): ?string => mb_strlen($record->name) > 28 || mb_strlen((string) $record->email) > 34
                        ? trim($record->name."\n".(string) $record->email)
                        : null)
                    ->description(fn (User $record): ?string => filled($record->email) ? str($record->email)->limit(34)->toString() : null),
                TextColumn::make('identity_number')
                    ->label('NIK / NIP')
                    ->state(fn (User $record): ?string => IdentityNumberDisplay::forCurrentUser($record->identity_number))
                    ->width('10rem')
                    ->placeholder('—')
                    ->tooltip(fn (User $record): ?string => IdentityNumberDisplay::canViewFullValue() && mb_strlen((string) $record->identity_number) > 18
                        ? $record->identity_number
                        : null)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('institution')
                    ->label('Instansi')
                    ->searchable()
                    ->width('13rem')
                    ->limit(24)
                    ->tooltip(fn (User $record): ?string => mb_strlen((string) $record->institution) > 24 ? $record->institution : null)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('roles.name')
                    ->label('Peran')
                    ->state(fn (User $record): array => $record->roles
                        ->map(fn (Role $role): string => ListUsers::roleLabel($role->name))
                        ->all())
                    ->badge()
                    ->limitList(2)
                    ->expandableLimitedList()
                    ->width('9rem')
                    ->placeholder('Belum ada peran'),
                TextColumn::make('account_status')
                    ->label('Status akun')
                    ->formatStateUsing(fn (?string $state): string => ListUsers::accountStatusLabel($state))
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'approved' => 'success',
                        'pending' => 'warning',
                        'rejected', 'suspended' => 'danger',
                        default => 'gray',
                    })
                    ->width('9rem'),
                TextColumn::make('data_source')
                    ->label('Sumber data')
                    ->state(fn (User $record): string => $record->isManagedByMetabase() ? 'Metabase' : 'Lokal')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Metabase' ? 'info' : 'gray')
                    ->width('8rem')
                    ->toggleable(),
                TextColumn::make('submissions_count')
                    ->label('Kuesioner terkait')
                    ->badge()
                    ->color(fn (mixed $state): string => (int) $state > 0 ? 'success' : 'gray')
                    ->sortable()
                    ->width('9rem')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('last_login_at')
                    ->label('Login terakhir')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->width('11rem')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->deferColumnManager(false)
            ->filters([
                SelectFilter::make('account_status')
                    ->label('Status akun')
                    ->options([
                        'pending' => 'Menunggu verifikasi',
                        'approved' => 'Disetujui',
                        'rejected' => 'Ditolak',
                        'suspended' => 'Ditangguhkan',
                    ]),
                SelectFilter::make('role')
                    ->label('Peran')
                    ->options(fn (): array => Role::query()
                        ->orderBy('name')
                        ->get(['id', 'name'])
                        ->mapWithKeys(fn (Role $role): array => [$role->getKey() => ListUsers::roleLabel($role->name)])
                        ->all())
                    ->query(function (Builder $query, array $data): Builder {
                        $roleId = $data['value'] ?? null;

                        if (blank($roleId)) {
                            return $query;
                        }

                        return $query->whereHas('roles', fn (Builder $roles): Builder => $roles->whereKey($roleId));
                    }),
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
            ->defaultSort('id', 'desc')
            ->headerActions([
                Action::make('table_guide')
                    ->label('Panduan')
                    ->icon('heroicon-o-information-circle')
                    ->iconButton()
                    ->color('info')
                    ->tooltip('Lihat panduan tabel')
                    ->modalHeading('Panduan Pengguna')
                    ->modalDescription('Setiap baris mewakili satu akun. Nama dan email ditampilkan bersama agar mudah dikenali. NIK/NIP disembunyikan dari kolom awal dan dimasking untuk selain super admin; kolom tambahan dapat diatur melalui Pilih kolom. Gunakan pencarian atau Filter untuk menyaring status akun, peran, dan tanggal pembuatan. Akun bersumber Metabase diperbarui lewat Sync dari Metabase, sedangkan peran, status, dan password diatur lewat Atur akses. Semua tindakan tersedia pada menu Aksi di setiap baris.')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->action(fn (): null => null),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make()->label('Lihat detail'),
                    SyncFromMetabaseAction::make(),
                    IssueLoginCodeAction::forUser(),
                    Action::make('sync_legacy')
                        ->label('Kaitkan riwayat lama')
                        ->icon('heroicon-o-link')
                        ->color('info')
                        ->requiresConfirmation()
                        ->modalHeading('Kaitkan riwayat akun?')
                        ->modalDescription('Riwayat kuesioner dan penugasan program lama yang cocok akan dikaitkan ke akun ini.')
                        ->action(function (User $record): void {
                            $stats = AccountLinkingService::linkUserToLegacyData($record, Auth::id());

                            Notification::make()
                                ->title('Sinkronisasi data lama selesai')
                                ->body("{$stats['linked_submissions']} kuesioner baru dikaitkan & {$stats['linked_sessions']} penugasan program dihubungkan.")
                                ->success()
                                ->send();
                        }),
                    EditAction::make()->label(fn (User $record): string => $record->isManagedByMetabase() ? 'Atur akses' : 'Ubah akun'),
                ])
                    ->label('Aksi')
                    ->icon('heroicon-o-ellipsis-horizontal'),
                Action::make('approve')
                    ->label('Setujui')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Setujui akun pengguna?')
                    ->modalDescription('Akun akan aktif dan otomatis disinkronkan dengan riwayat kuesioner lama.')
                    ->visible(fn (User $record): bool => $record->account_status === 'pending')
                    ->action(function (User $record): void {
                        $record->forceFill([
                            'account_status' => 'approved',
                            'approved_at' => now(),
                            'approved_by' => Auth::id(),
                        ])->save();

                        AccountLinkingService::linkUserToLegacyData($record, Auth::id());
                    }),
            ]);
    }
}
