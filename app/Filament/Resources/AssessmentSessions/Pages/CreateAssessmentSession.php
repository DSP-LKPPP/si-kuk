<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\Pages;

use App\Filament\Resources\AssessmentSessions\AssessmentSessionResource;
use App\Models\SurveyForm;
use App\Support\RespondentType;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateAssessmentSession extends CreateRecord
{
    protected static string $resource = AssessmentSessionResource::class;

    public function getTitle(): string
    {
        return 'Buat Jadwal Pelaksanaan Ujian Baru';
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();
        unset($data['pelaksana_ids'], $data['pengawas_ids'], $data['asesor_ids']);

        return $data;
    }

    protected function afterCreate(): void
    {
        $state = $this->form->getState();
        $session = $this->record;

        foreach (RespondentType::ASSIGNED_STAFF as $role) {
            $session->assignStaff($role, $state[$role.'_ids'] ?? [], auth()->id());
        }

        foreach ($session->allowedAudiences() as $audience) {
            SurveyForm::firstOrCreate(
                ['assessment_session_id' => $session->id, 'audience' => $audience],
                [
                    'code' => strtoupper(substr($session->code, 0, 50)).'-'.$audience,
                    'name' => $session->name.' · '.RespondentType::label($audience),
                    'description' => 'Template kuesioner untuk '.Str::lower(RespondentType::label($audience)).' pada program '.$session->name.'.',
                    'allow_guest' => false,
                    'is_active' => true,
                ],
            );
        }
    }
}
