<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Integrations\AssessmentSessions\Providers\MockAssessmentSessionProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MockAssessmentSessionController
{
    public function __invoke(Request $request, MockAssessmentSessionProvider $provider): JsonResponse
    {
        $token = (string) config('integrations.assessment_sessions.demo.token');
        $provided = (string) $request->bearerToken();

        abort_if(app()->environment('production'), 404);
        abort_if($token === '' || ! hash_equals($token, $provided), 401, 'Bearer token tidak valid.');

        $sessions = $provider->sessions();

        return response()->json([
            'data' => $sessions,
            'meta' => ['count' => count($sessions), 'simulated' => true],
        ]);
    }
}
