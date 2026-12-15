<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\SurveyForm;
use App\Services\SurveyClusterAssigner;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('survey:assign-clusters
    {--form= : ID template tertentu saja}
    {--overwrite : Timpa kluster yang sudah dipilih dengan saran otomatis}
    {--install-defaults : Buat skema kluster bawaan Level 1 bila belum ada}')]
#[Description('Menghubungkan pertanyaan template ke kluster berdasarkan pertanyaan yang sudah berkluster dan katalog skema')]
class AssignSurveyClusters extends Command
{
    public function handle(SurveyClusterAssigner $assigner): int
    {
        if ($this->option('install-defaults')) {
            $created = $assigner->installDefaultSchemes();
            $this->info("Skema kluster bawaan dibuat: {$created}.");
        }

        $overwrite = (bool) $this->option('overwrite');

        if (filled($this->option('form'))) {
            $form = SurveyForm::query()->findOrFail((int) $this->option('form'));
            $assigned = $assigner->assignForm($form, $overwrite);
            $this->info("{$assigned} pertanyaan pada template \"{$form->name}\" dihubungkan ke kluster.");

            return self::SUCCESS;
        }

        $result = $assigner->assignAll($overwrite);
        $this->info("{$result['questions']} pertanyaan pada {$result['forms']} template dihubungkan ke kluster.");

        return self::SUCCESS;
    }
}
