<?php

declare(strict_types=1);

namespace App\Filament\Resources\IssueHandlers\Pages;

use App\Filament\Resources\IssueHandlers\IssueHandlerResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Enums\Width;

class ManageIssueHandlers extends ManageRecords
{
    protected static string $resource = IssueHandlerResource::class;

    protected ?string $subheading = 'Nama yang menangani kendala ujian menurut kuesioner. PPSDM tidak mencatatnya, jadi rapikan dan tautkan ke akun di sini.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Tambah petugas')->modalWidth(Width::Large)->createAnother(false)];
    }
}
