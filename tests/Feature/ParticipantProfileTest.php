<?php

declare(strict_types=1);

use App\Integrations\Metabase\Models\ApiUserMapping;
use App\Integrations\Monitoring\Models\ApiProvider;
use App\Models\ParticipantProfile;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a profile keeps leading zeros and hides identity numbers when serialized', function () {
    $profile = ParticipantProfile::factory()->create([
        'nik' => '0000000000000001',
        'exam_number' => '012345678',
    ]);

    $stored = $profile->user->participantProfile;

    expect($stored->nik)->toBe('0000000000000001')
        ->and($stored->exam_number)->toBe('012345678')
        ->and($stored->toArray())->not->toHaveKeys(['nip', 'nik', 'nrp']);
});

test('a user can only have one profile', function () {
    $profile = ParticipantProfile::factory()->create();

    ParticipantProfile::factory()->create(['user_id' => $profile->user_id]);
})->throws(UniqueConstraintViolationException::class);

test('an exam number cannot belong to two profiles but may be empty', function () {
    ParticipantProfile::factory()->count(2)->create(['exam_number' => null]);
    ParticipantProfile::factory()->create(['exam_number' => '012345678']);

    ParticipantProfile::factory()->create(['exam_number' => '012345678']);
})->throws(UniqueConstraintViolationException::class);

test('an external user can only be mapped once per provider', function () {
    $provider = ApiProvider::query()->create(['code' => 'metabase', 'name' => 'Metabase']);
    $profiles = ParticipantProfile::factory()->count(2)->create();

    foreach ($profiles as $profile) {
        ApiUserMapping::query()->create([
            'provider_id' => $provider->id,
            'user_id' => $profile->user_id,
            'external_id' => '1001',
        ]);
    }
})->throws(UniqueConstraintViolationException::class);
