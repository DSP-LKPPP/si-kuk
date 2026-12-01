<?php

declare(strict_types=1);

namespace App\Integrations\AssessmentSessions\Contracts;

interface AssessmentSessionApiProvider
{
    /** @return list<array<string, mixed>> */
    public function fetchSessions(): array;
}
