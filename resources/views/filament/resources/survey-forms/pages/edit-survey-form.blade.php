<x-filament-panels::page>
    @include('filament.resources.survey-forms.pages.builder-form', [
        'mode' => 'edit',
        'form' => $form,
        'initialSections' => $initialSections,
        'programs' => $programs,
        'clusterSchemes' => $clusterSchemes ?? [],
        'latestVersion' => $latestVersion ?? null,
        'publishedVersion' => $publishedVersion ?? null,
        'draftDiff' => $draftDiff ?? null,
        'versionHistory' => $versionHistory ?? [],
    ])
</x-filament-panels::page>
