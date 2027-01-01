<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyClusterSchemes\Pages;

use App\Filament\Resources\SurveyClusterSchemes\SurveyClusterSchemeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListSurveyClusterSchemes extends ListRecords
{
    protected static string $resource = SurveyClusterSchemeResource::class;

    protected ?string $subheading = 'Topik penilaian yang mengelompokkan pertanyaan di laporan, dikelompokkan per level ujian.';

    public function getTabs(): array
    {
        $tabs = [
            'all' => ['label' => 'Semua', 'scope' => fn (Builder $query): Builder => $query],
            'used' => ['label' => 'Dipakai', 'scope' => fn (Builder $query): Builder => $query->where('is_active', true)->has('forms')],
            'unused' => ['label' => 'Belum dipakai', 'scope' => fn (Builder $query): Builder => $query->where('is_active', true)->doesntHave('forms')],
            'inactive' => ['label' => 'Nonaktif', 'scope' => fn (Builder $query): Builder => $query->where('is_active', false)],
        ];

        return array_map(fn (array $tab): Tab => Tab::make($tab['label'])
            ->badge((string) $tab['scope'](SurveyClusterSchemeResource::getEloquentQuery())->count())
            ->modifyQueryUsing($tab['scope']), $tabs);
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Buat kluster')->icon('heroicon-o-plus'),
        ];
    }
}
