<x-filament-panels::page>
    @include('filament.resources.survey-forms.pages.builder-form', ['mode' => 'create', 'form' => null, 'initialSections' => $initialSections, 'programs' => $programs, 'clusterSchemes' => $clusterSchemes ?? []])
</x-filament-panels::page>
