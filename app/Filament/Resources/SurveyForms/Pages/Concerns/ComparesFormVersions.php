<?php

declare(strict_types=1);

namespace App\Filament\Resources\SurveyForms\Pages\Concerns;

use App\Services\SurveyFormBuilder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Renderless;

trait ComparesFormVersions
{
    /**
     * Dipanggil panel riwayat saat pengguna memilih pembanding selain versi tepat sebelumnya.
     *
     * @return array<string, mixed>
     */
    #[Renderless]
    public function compareFormVersions(int $baseVersionId, int $versionId): array
    {
        $form = $this->record;
        abort_unless(Gate::any(['view', 'update'], $form), 403);

        return SurveyFormBuilder::compareVersions(
            $form->versions()->findOrFail($baseVersionId),
            $form->versions()->findOrFail($versionId),
        );
    }
}
