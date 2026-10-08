<x-filament-panels::page>
    @include('filament.resources.survey-forms.pages.builder-form', ['mode' => 'edit', 'form' => $form, 'initialSections' => $initialSections, 'programs' => $programs])
</x-filament-panels::page>
