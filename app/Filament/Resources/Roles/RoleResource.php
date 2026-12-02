<?php

declare(strict_types=1);

namespace App\Filament\Resources\Roles;

use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\Roles\Pages\ViewRole;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use BezhanSalleh\FilamentShield\Support\Utils;
use BezhanSalleh\FilamentShield\Traits\HasShieldFormComponents;
use BezhanSalleh\PluginEssentials\Concerns\Resource as Essentials;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Panel;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;
use Override;

class RoleResource extends Resource
{
    use Essentials\BelongsToParent;
    use Essentials\BelongsToTenant;
    use Essentials\HasGlobalSearch;
    use Essentials\HasLabels;
    use Essentials\HasNavigation;
    use HasShieldFormComponents;

    protected static ?string $recordTitleAttribute = 'name';

    #[Override]
    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make()
                    ->schema([
                        Section::make()
                            ->schema([
                                TextInput::make('name')
                                    ->label(__('filament-shield::filament-shield.field.name'))
                                    ->unique(
                                        ignoreRecord: true, /** @phpstan-ignore-next-line */
                                        modifyRuleUsing: fn (Unique $rule): Unique => Utils::isTenancyEnabled() ? $rule->where(Utils::getTenantModelForeignKey(), Filament::getTenant()?->id) : $rule
                                    )
                                    ->required()
                                    ->maxLength(255),

                                TextInput::make('guard_name')
                                    ->label(__('filament-shield::filament-shield.field.guard_name'))
                                    ->default(Utils::getFilamentAuthGuard())
                                    ->nullable()
                                    ->maxLength(255),

                                Select::make(config('permission.column_names.team_foreign_key'))
                                    ->label(__('filament-shield::filament-shield.field.team'))
                                    ->placeholder(__('filament-shield::filament-shield.field.team.placeholder'))
                                    /** @phpstan-ignore-next-line */
                                    ->default(Filament::getTenant()?->id)
                                    ->options(fn (): array => in_array(Utils::getTenantModel(), [null, '', '0'], true) ? [] : Utils::getTenantModel()::pluck('name', 'id')->toArray())
                                    ->visible(fn (): bool => static::shield()->isCentralApp() && Utils::isTenancyEnabled())
                                    ->dehydrated(fn (): bool => static::shield()->isCentralApp() && Utils::isTenancyEnabled()),
                                static::getSelectAllFormComponent(),

                            ])
                            ->columns([
                                'sm' => 2,
                                'lg' => 3,
                            ])
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
                static::getShieldFormComponents(),
            ]);
    }

    #[Override]
    public static function table(Table $table): Table
    {
        return $table
            ->heading(fn (ListRoles $livewire): string => $livewire->getContextualTableHeading())
            ->description(fn (ListRoles $livewire): string => $livewire->getContextualTableDescription())
            ->columns([
                TextColumn::make('name')
                    ->weight(FontWeight::Medium)
                    ->label('Peran')
                    ->formatStateUsing(fn (string $state): string => Str::headline($state))
                    ->searchable()
                    ->sortable()
                    ->width('14rem')
                    ->limit(28)
                    ->tooltip(fn (TextColumn $column): ?string => mb_strlen((string) $column->getState()) > 28
                        ? (string) $column->getState()
                        : null),
                TextColumn::make('guard_name')
                    ->badge()
                    ->color('warning')
                    ->label('Guard')
                    ->width('7rem'),
                TextColumn::make('team.name')
                    ->default('Global')
                    ->badge()
                    ->color(fn (mixed $state): string => str($state)->contains('Global') ? 'gray' : 'primary')
                    ->label('Tim')
                    ->width('12rem')
                    ->limit(20)
                    ->tooltip(fn (TextColumn $column): ?string => mb_strlen((string) $column->getState()) > 20
                        ? (string) $column->getState()
                        : null)
                    ->searchable()
                    ->visible(fn (): bool => static::shield()->isCentralApp() && Utils::isTenancyEnabled()),
                TextColumn::make('permissions_count')
                    ->badge()
                    ->label('Izin terhubung')
                    ->counts('permissions')
                    ->color('primary')
                    ->sortable()
                    ->width('8rem'),
                TextColumn::make('updated_at')
                    ->label('Terakhir diubah')
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->width('11rem')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->deferColumnManager(false)
            ->filters([
                SelectFilter::make('guard_name')
                    ->label('Guard')
                    ->options(function (): array {
                        $roleModel = static::getModel();

                        return $roleModel::query()
                            ->select('guard_name')
                            ->distinct()
                            ->orderBy('guard_name')
                            ->pluck('guard_name', 'guard_name')
                            ->mapWithKeys(fn (string $guardName): array => [$guardName => Str::headline($guardName)])
                            ->all();
                    }),
                SelectFilter::make('permission_state')
                    ->label('Izin terhubung')
                    ->options([
                        'has_permissions' => 'Memiliki izin',
                        'without_permissions' => 'Belum ada izin',
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'has_permissions' => $query->whereHas('permissions'),
                        'without_permissions' => $query->whereDoesntHave('permissions'),
                        default => $query,
                    }),
                Filter::make('updated_at')
                    ->label('Tanggal perubahan')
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
                            $query->whereDate('updated_at', '>=', $startDate);
                        }

                        if (filled($endDate)) {
                            $query->whereDate('updated_at', '<=', $endDate);
                        } elseif (filled($startDate)) {
                            $query->whereDate('updated_at', '<=', now()->toDateString());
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
                    ->modalHeading('Panduan Peran & Izin')
                    ->modalDescription('Setiap baris mewakili satu peran akses. Jumlah izin menghitung izin yang terhubung langsung ke peran; akses khusus yang diberikan oleh aturan aplikasi tidak dihitung di sini. Gunakan Filter untuk mencari berdasarkan guard, izin terhubung, dan tanggal perubahan. Kelola izin melalui tindakan Ubah pada peran terkait.')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->action(fn (): null => null),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                DeleteBulkAction::make(),
            ]);
    }

    #[Override]
    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoles::route('/'),
            'create' => CreateRole::route('/create'),
            'view' => ViewRole::route('/{record}'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }

    #[Override]
    public static function getModel(): string
    {
        return Utils::getRoleModel();
    }

    public static function getSlug(?Panel $panel = null): string
    {
        return Utils::getResourceSlug();
    }

    public static function getCluster(): ?string
    {
        return Utils::getResourceCluster();
    }

    public static function getEssentialsPlugin(): ?FilamentShieldPlugin
    {
        return FilamentShieldPlugin::get();
    }
}
