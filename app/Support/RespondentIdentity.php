<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;

/**
 * Identitas responden yang berasal dari database LKPP. Di kuesioner nilainya terisi otomatis dan terkunci;
 * yang kosong atau tidak punya padanan pilihan di kuesioner tetap diisi oleh respondennya.
 */
class RespondentIdentity
{
    private const FIELDS = [
        RespondentType::PESERTA => ['respondent_name', 'identity_number', 'institution', 'age_group', 'occupation', 'education'],
        RespondentType::PENGAWAS => ['respondent_name', 'identity_number', 'institution'],
        RespondentType::PELAKSANA => ['respondent_name'],
    ];

    /**
     * @return array<string, string> per nama isian kuesioner
     */
    public static function lockedFor(?User $user, string $audience): array
    {
        if ($user === null || ! $user->isManagedByMetabase()) {
            return [];
        }

        $profile = $user->participantProfile;
        $values = [
            'respondent_name' => $user->name,
            'identity_number' => $user->identity_number,
            'institution' => $user->institution,
            'age_group' => $user->ageGroup(),
            'occupation' => self::occupation($profile?->employment),
            'education' => self::education($profile?->last_education),
        ];

        return array_filter(
            array_intersect_key($values, array_flip(self::FIELDS[$audience] ?? ['respondent_name', 'institution'])),
            filled(...),
        );
    }

    /**
     * "Honorer/Kontrak" sengaja tidak dipetakan karena bisa berarti PPPK maupun bukan ASN.
     */
    private static function occupation(?string $employment): ?string
    {
        $employment = mb_strtoupper(trim((string) $employment));

        return match (true) {
            $employment === 'PNS', $employment === 'PPPK' => $employment,
            str_starts_with($employment, 'TNI'), $employment === 'POLRI' => 'TNI / Polri',
            in_array($employment, ['BUMN', 'BUMD'], true) => 'Pegawai BUMN / BUMD',
            $employment === 'SWASTA' => 'Swasta / Lainnya',
            default => null,
        };
    }

    /**
     * "Profesi" sengaja tidak dipetakan karena jenjangnya di antara S1 dan S2.
     */
    private static function education(?string $lastEducation): ?string
    {
        $lastEducation = mb_strtoupper(trim((string) $lastEducation));

        return match (true) {
            str_starts_with($lastEducation, 'SLTA') => 'SMA / Sederajat',
            $lastEducation === 'DIPLOMA IV', str_starts_with($lastEducation, 'S-1') => 'D4 / S1',
            str_starts_with($lastEducation, 'DIPLOMA I') => 'D1 / D2 / D3',
            str_starts_with($lastEducation, 'S-2') => 'S2',
            str_starts_with($lastEducation, 'S-3') => 'S3',
            default => null,
        };
    }
}
