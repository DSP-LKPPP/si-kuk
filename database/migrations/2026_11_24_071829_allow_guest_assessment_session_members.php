<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_session_members', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });

        $knownParticipants = [];

        DB::table('assessment_session_members')
            ->where('role', 'peserta')
            ->orderBy('id')
            ->get(['assessment_session_id', 'user_id', 'identity_number', 'email'])
            ->each(function (object $member) use (&$knownParticipants): void {
                foreach ($this->participantKeys($member) as $key) {
                    $knownParticipants[$key] = true;
                }
            });

        DB::table('survey_submissions')
            ->where('respondent_type', 'peserta')
            ->whereNotNull('assessment_session_id')
            ->orderBy('id')
            ->chunkById(250, function ($submissions) use (&$knownParticipants): void {
                $members = [];

                foreach ($submissions as $submission) {
                    $keys = $this->participantKeys($submission);
                    if (array_intersect_key(array_flip($keys), $knownParticipants) !== []) {
                        continue;
                    }

                    $members[] = [
                        'assessment_session_id' => $submission->assessment_session_id,
                        'user_id' => $submission->user_id,
                        'identity_number' => $submission->identity_number,
                        'email' => $submission->respondent_email,
                        'full_name' => $submission->respondent_name,
                        'role' => 'peserta',
                        'attendance_status' => in_array($submission->status, ['submitted', 'completed'], true) ? 'hadir' : null,
                        'assigned_by' => null,
                        'created_at' => $submission->created_at ?? now(),
                        'updated_at' => $submission->updated_at ?? now(),
                    ];

                    foreach ($keys as $key) {
                        $knownParticipants[$key] = true;
                    }
                }

                if ($members !== []) {
                    DB::table('assessment_session_members')->insert($members);
                }
            });
    }

    public function down(): void
    {
        if (DB::table('assessment_session_members')->whereNull('user_id')->exists()) {
            throw new RuntimeException('Guest participant records exist; link or remove them before rolling back this migration.');
        }

        Schema::table('assessment_session_members', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    /**
     * @return list<string>
     */
    private function participantKeys(object $participant): array
    {
        $keys = [];
        $sessionId = (int) $participant->assessment_session_id;

        if ($sessionId <= 0) {
            return $keys;
        }

        if (! empty($participant->user_id)) {
            $keys[] = "{$sessionId}:user:{$participant->user_id}";
        }

        $identityNumber = trim((string) ($participant->identity_number ?? ''));
        if ($identityNumber !== '') {
            $keys[] = "{$sessionId}:identity:{$identityNumber}";
        }

        $email = Str::lower(trim((string) ($participant->email ?? $participant->respondent_email ?? '')));
        if ($email !== '') {
            $keys[] = "{$sessionId}:email:{$email}";
        }

        return $keys;
    }
};
