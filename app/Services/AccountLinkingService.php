<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AssessmentSession;
use App\Models\AssessmentSessionMember;
use App\Models\SurveySubmission;
use App\Models\User;
use App\Support\RespondentType;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class AccountLinkingService
{
    /**
     * Cari akun User yang cocok untuk satu SurveySubmission berdasarkan email, NIK/NIP, atau nama.
     */
    public static function resolveMatchingUserForSubmission(SurveySubmission $submission): ?User
    {
        $email = Str::lower(trim((string) $submission->respondent_email));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $byEmail = User::query()
                ->whereRaw('LOWER(TRIM(email)) = ?', [$email])
                ->first();
            if ($byEmail) {
                return $byEmail;
            }
        }

        $identityNumber = trim((string) $submission->identity_number);
        if ($identityNumber !== '') {
            $byIdentity = User::query()
                ->where('identity_number', $identityNumber)
                ->first();
            if ($byIdentity) {
                return $byIdentity;
            }
        }

        $type = (string) ($submission->respondent_type ?: 'peserta');
        $candidateName = match ($type) {
            'pengawas' => trim((string) ($submission->respondent_name ?: $submission->main_proctor_name)),
            'pelaksana' => trim((string) ($submission->respondent_name ?: $submission->execution_label)),
            default => trim((string) $submission->respondent_name),
        };

        if ($candidateName === '') {
            return null;
        }

        $normalizedTarget = Str::lower(
            $type === 'pelaksana'
                ? SurveyResultImportService::normalizeOrganizerName($candidateName)
                : SurveyResultImportService::normalizeRespondentName($candidateName)
        );

        if ($normalizedTarget === '') {
            return null;
        }

        $byName = User::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', [$normalizedTarget])
            ->when($type === 'pelaksana', fn ($q) => $q->orWhereRaw('LOWER(TRIM(institution)) = ?', [$normalizedTarget]))
            ->first();

        return $byName;
    }

    /**
     * Kaitkan satu submission (beserta seluruh submission lain milik responden yang sama) ke akun User.
     *
     * @return array{linked_submissions: int, linked_sessions: int}
     */
    public static function linkSubmissionToUser(SurveySubmission $submission, User $user, ?int $actorId = null): array
    {
        return DB::transaction(function () use ($submission, $user, $actorId): array {
            $roleName = RespondentType::isValid($submission->respondent_type)
                ? $submission->respondent_type
                : 'peserta';

            self::ensureUserHasRole($user, $roleName);

            $updatesOnUser = [];
            if (empty($user->identity_number) && ! empty($submission->identity_number)) {
                $updatesOnUser['identity_number'] = $submission->identity_number;
            }
            if (empty($user->institution)) {
                $inst = $submission->institution ?: $submission->execution_label;
                if (! empty($inst)) {
                    $updatesOnUser['institution'] = $inst;
                }
            }
            if ($updatesOnUser !== []) {
                $user->update($updatesOnUser);
            }

            $submission->update(['user_id' => $user->id]);

            // Kaitkan juga seluruh submission lain yang belum memiliki user_id dengan identitas yang sama
            $siblingQuery = SurveySubmission::query()
                ->whereNull('user_id')
                ->where('respondent_type', $roleName);

            $email = Str::lower(trim((string) $submission->respondent_email));
            $identity = trim((string) $submission->identity_number);
            $name = Str::lower(trim((string) $submission->respondent_name));

            $hasCondition = false;
            $siblingQuery->where(function ($q) use ($email, $identity, $name, &$hasCondition): void {
                if ($email !== '') {
                    $q->orWhereRaw('LOWER(TRIM(respondent_email)) = ?', [$email]);
                    $hasCondition = true;
                }
                if ($identity !== '') {
                    $q->orWhere('identity_number', $identity);
                    $hasCondition = true;
                }
                if ($name !== '') {
                    $q->orWhereRaw('LOWER(TRIM(respondent_name)) = ?', [$name]);
                    $hasCondition = true;
                }
            });

            $extraLinked = $hasCondition ? $siblingQuery->update(['user_id' => $user->id]) : 0;
            $totalLinkedSubmissions = 1 + $extraLinked;

            $syncResult = self::linkUserToLegacyData($user, $actorId);

            return [
                'linked_submissions' => $totalLinkedSubmissions + $syncResult['linked_submissions'],
                'linked_sessions' => $syncResult['linked_sessions'],
            ];
        });
    }

    /**
     * Buat akun baru atau kaitkan ke akun yang sudah ada dari baris SurveySubmission.
     *
     * @return array{user: User, linked_submissions: int, linked_sessions: int}
     */
    public static function createOrLinkUserFromSubmission(SurveySubmission $submission, array $data, ?int $actorId = null): array
    {
        $mode = (string) ($data['link_mode'] ?? 'existing');
        $roleName = RespondentType::isValid($submission->respondent_type)
            ? $submission->respondent_type
            : 'peserta';

        if ($mode === 'existing' && ! empty($data['user_id'])) {
            $user = User::findOrFail((int) $data['user_id']);
            $stats = self::linkSubmissionToUser($submission, $user, $actorId);

            return [
                'user' => $user,
                'linked_submissions' => $stats['linked_submissions'],
                'linked_sessions' => $stats['linked_sessions'],
            ];
        }

        $rawName = trim((string) ($data['name'] ?? $submission->respondent_name ?? $submission->main_proctor_name ?? $submission->execution_label ?? 'Responden'));
        $rawEmail = Str::lower(trim((string) ($data['email'] ?? $submission->respondent_email ?? '')));
        if ($rawEmail === '') {
            $rawEmail = self::generateUniquePlaceholderEmail($rawName, $roleName);
        }

        $user = User::query()->whereRaw('LOWER(TRIM(email)) = ?', [$rawEmail])->first();
        if (! $user) {
            $user = User::create([
                'name' => $rawName,
                'email' => $rawEmail,
                'identity_number' => ! empty($data['identity_number']) ? trim((string) $data['identity_number']) : $submission->identity_number,
                'institution' => ! empty($data['institution']) ? trim((string) $data['institution']) : ($submission->institution ?: $submission->execution_label),
                'password' => ! empty($data['password']) ? (string) $data['password'] : 'password123',
                'account_status' => 'approved',
                'approved_at' => now(),
                'approved_by' => $actorId,
            ]);
        }

        $stats = self::linkSubmissionToUser($submission, $user, $actorId);

        return [
            'user' => $user,
            'linked_submissions' => $stats['linked_submissions'],
            'linked_sessions' => $stats['linked_sessions'],
        ];
    }

    /**
     * Sinkronkan akun User dengan seluruh data lama (SurveySubmission & AssessmentSession).
     *
     * Penugasan lewat kecocokan nama hanya dilakukan jika dijalankan admin ($actorId terisi), karena
     * nama dan instansi dapat diubah sendiri oleh pemilik akun.
     *
     * @return array{linked_submissions: int, linked_sessions: int}
     */
    public static function linkUserToLegacyData(User $user, ?int $actorId = null): array
    {
        $email = Str::lower(trim((string) $user->email));
        $identity = trim((string) $user->identity_number);
        $nameLower = Str::lower(trim((string) $user->name));
        $instLower = Str::lower(trim((string) $user->institution));

        $existingRoles = array_values(array_intersect(RespondentType::values(), $user->getRoleNames()->all()));
        $allowedRespondentTypes = $existingRoles !== [] ? $existingRoles : ['peserta'];

        $query = SurveySubmission::query()
            ->whereNull('user_id')
            ->whereIn('respondent_type', $allowedRespondentTypes);
        $hasCondition = false;

        $query->where(function ($q) use ($email, $identity, $nameLower, $instLower, $allowedRespondentTypes, &$hasCondition): void {
            if ($email !== '' && ! str_ends_with($email, '@kuk.local')) {
                $q->orWhereRaw('LOWER(TRIM(respondent_email)) = ?', [$email]);
                $hasCondition = true;
            }
            if ($identity !== '') {
                $q->orWhere('identity_number', $identity);
                $hasCondition = true;
            }
            if ($nameLower !== '') {
                $q->orWhereRaw('LOWER(TRIM(respondent_name)) = ?', [$nameLower]);
                $hasCondition = true;
            }
            if ($instLower !== '' && in_array('pelaksana', $allowedRespondentTypes, true)) {
                $q->orWhere(function ($subQ) use ($instLower): void {
                    $subQ->where('respondent_type', 'pelaksana')
                        ->where(function ($inner) use ($instLower): void {
                            $inner->whereRaw('LOWER(TRIM(respondent_name)) = ?', [$instLower])
                                ->orWhereRaw('LOWER(TRIM(execution_label)) = ?', [$instLower]);
                        });
                });
                $hasCondition = true;
            }
        });

        $linkedSubmissions = $hasCondition ? $query->update(['user_id' => $user->id]) : 0;

        if ($existingRoles === []) {
            self::ensureUserHasRole($user, 'peserta');
        }

        // Sinkronkan penugasan assessment_session_members untuk pengawas dan pelaksana
        $linkedSessions = 0;
        $userRoles = $user->getRoleNames()->all();

        if (in_array('pengawas', $userRoles, true) && $nameLower !== '') {
            $sessionIds = SurveySubmission::query()
                ->whereNotNull('assessment_session_id')
                ->where(function ($q) use ($user, $nameLower, $actorId): void {
                    $q->where(fn ($sub) => $sub->where('user_id', $user->id)->where('respondent_type', 'pengawas'));

                    if ($actorId !== null) {
                        $q->orWhereRaw('LOWER(TRIM(main_proctor_name)) = ?', [$nameLower]);
                    }
                })
                ->distinct()
                ->pluck('assessment_session_id')
                ->all();

            foreach ($sessionIds as $sid) {
                $exists = DB::table('assessment_session_members')
                    ->where('assessment_session_id', (int) $sid)
                    ->where('user_id', $user->id)
                    ->where('role', 'pengawas')
                    ->exists();
                if (! $exists) {
                    DB::table('assessment_session_members')->insert([
                        'assessment_session_id' => (int) $sid,
                        'user_id' => $user->id,
                        'role' => 'pengawas',
                        'assigned_by' => $actorId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $linkedSessions++;
                }
            }
        }

        if (in_array('pelaksana', $userRoles, true)) {
            $matchNames = $actorId === null ? [] : array_values(array_filter([$nameLower, $instLower]));
            if ($nameLower !== '' || $instLower !== '') {
                $sessionIds = AssessmentSession::query()
                    ->where('delivery_mode', '!=', 'online')
                    ->where(function ($q) use ($matchNames, $user): void {
                        foreach ($matchNames as $mn) {
                            $q->orWhereRaw('LOWER(TRIM(name)) = ?', [$mn]);
                        }
                        $q->orWhereHas('submissions', fn ($sub) => $sub->where('user_id', $user->id)->where('respondent_type', 'pelaksana'));
                    })
                    ->pluck('id')
                    ->all();

                foreach ($sessionIds as $sid) {
                    $exists = DB::table('assessment_session_members')
                        ->where('assessment_session_id', (int) $sid)
                        ->where('user_id', $user->id)
                        ->where('role', 'pelaksana')
                        ->exists();
                    if (! $exists) {
                        DB::table('assessment_session_members')->insert([
                            'assessment_session_id' => (int) $sid,
                            'user_id' => $user->id,
                            'role' => 'pelaksana',
                            'assigned_by' => $actorId,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        $linkedSessions++;
                    }
                }
            }
        }

        return [
            'linked_submissions' => $linkedSubmissions,
            'linked_sessions' => $linkedSessions,
        ];
    }

    /**
     * Sinkronisasi massal seluruh data lama ke akun yang sudah ada,
     * serta opsional membuatkan akun otomatis untuk Pengawas / Penyelenggara / Peserta.
     *
     * @return array{linked_submissions: int, linked_sessions: int, created_users: int}
     */
    public static function syncAllLegacyData(
        bool $autoCreateStaffAccounts = false,
        bool $autoCreateParticipantAccounts = false,
        ?int $actorId = null,
        ?int $onlySessionId = null,
    ): array {
        $totalLinkedSubmissions = 0;
        $totalLinkedSessions = 0;
        $createdUsers = 0;

        // 1. Cocokkan seluruh akun User yang sudah ada dengan data lama
        foreach (User::query()->cursor() as $user) {
            $res = self::linkUserToLegacyData($user, $actorId);
            $totalLinkedSubmissions += $res['linked_submissions'];
            $totalLinkedSessions += $res['linked_sessions'];
        }

        // 2. Jika diminta buat akun otomatis untuk Pengawas & Penyelenggara (Staff)
        if ($autoCreateStaffAccounts) {
            $unlinkedStaff = SurveySubmission::query()
                ->whereNull('user_id')
                ->whereIn('respondent_type', ['pengawas', 'pelaksana'])
                ->when($onlySessionId, fn ($q) => $q->where('assessment_session_id', $onlySessionId))
                ->get();

            foreach ($unlinkedStaff as $sub) {
                $sub->refresh();
                if ($sub->user_id !== null) {
                    continue;
                }
                $res = self::createOrLinkUserFromSubmission($sub, ['link_mode' => 'create'], $actorId);
                $createdUsers++;
                $totalLinkedSubmissions += $res['linked_submissions'];
                $totalLinkedSessions += $res['linked_sessions'];
            }
        }

        // 3. Jika diminta buat akun otomatis untuk Peserta yang belum punya akun
        if ($autoCreateParticipantAccounts) {
            $unlinkedParticipants = SurveySubmission::query()
                ->whereNull('user_id')
                ->where('respondent_type', 'peserta')
                ->when($onlySessionId, fn ($q) => $q->where('assessment_session_id', $onlySessionId))
                ->get();

            foreach ($unlinkedParticipants as $sub) {
                $sub->refresh();
                if ($sub->user_id !== null) {
                    continue;
                }
                if (empty($sub->respondent_name) && empty($sub->respondent_email)) {
                    continue;
                }
                $res = self::createOrLinkUserFromSubmission($sub, ['link_mode' => 'create'], $actorId);
                $createdUsers++;
                $totalLinkedSubmissions += $res['linked_submissions'];
                $totalLinkedSessions += $res['linked_sessions'];
            }
        }

        return [
            'linked_submissions' => $totalLinkedSubmissions,
            'linked_sessions' => $totalLinkedSessions,
            'created_users' => $createdUsers,
        ];
    }

    /**
     * Menghubungkan nama di daftar petugas ke akun, sekaligus memberi peran yang sesuai.
     */
    public static function linkMemberToAccount(AssessmentSessionMember $member, User $user): User
    {
        if ($user->hasAdminRole()) {
            throw new DomainException('Akun admin tidak dapat dijadikan petugas ujian.');
        }

        if ($user->account_status !== 'approved') {
            throw new DomainException('Akun ini belum disetujui atau sedang tidak aktif.');
        }

        $isAlreadyListed = AssessmentSessionMember::query()
            ->where('assessment_session_id', $member->assessment_session_id)
            ->where('role', $member->role)
            ->where('user_id', $user->id)
            ->whereKeyNot($member->id)
            ->exists();

        if ($isAlreadyListed) {
            throw new DomainException('Akun ini sudah bertugas dengan peran yang sama di jadwal ini.');
        }

        DB::transaction(function () use ($member, $user): void {
            self::ensureUserHasRole($user, $member->role);
            $member->update(['user_id' => $user->id, 'email' => $user->email]);
        });

        return $user;
    }

    /**
     * Memakai akun dengan email tersebut, atau membuatnya dengan password acak yang tidak diketahui siapa pun.
     */
    public static function linkMemberToEmail(AssessmentSessionMember $member, string $email, ?int $actorId = null): User
    {
        $email = Str::lower(trim($email));

        return DB::transaction(fn (): User => self::linkMemberToAccount($member, User::query()->firstOrCreate(['email' => $email], [
            'name' => $member->full_name,
            'password' => Hash::make(Str::random(40)),
            'account_status' => 'approved',
            'approved_at' => now(),
            'approved_by' => $actorId,
        ])));
    }

    public static function ensureUserHasRole(User $user, string $roleName): void
    {
        $role = Role::findOrCreate($roleName, 'web');
        if (! $user->hasRole($role)) {
            $user->assignRole($role);
        }
    }

    public static function generateUniquePlaceholderEmail(string $name, string $roleName): string
    {
        $base = Str::slug($name, '.') ?: $roleName;
        $candidate = "{$base}@kuk.local";
        $counter = 2;

        while (User::query()->whereRaw('LOWER(TRIM(email)) = ?', [Str::lower($candidate)])->exists()) {
            $candidate = "{$base}.{$counter}@kuk.local";
            $counter++;
        }

        return $candidate;
    }
}
