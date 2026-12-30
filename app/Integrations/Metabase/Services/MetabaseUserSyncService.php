<?php

declare(strict_types=1);

namespace App\Integrations\Metabase\Services;

use App\Enums\Participant\Gender;
use App\Enums\Security\RoleName;
use App\Integrations\AssessmentSessions\Models\ApiSyncLog;
use App\Integrations\Metabase\Clients\MetabaseClient;
use App\Integrations\Metabase\Exceptions\MetabaseSyncException;
use App\Integrations\Metabase\Models\ApiUserMapping;
use App\Integrations\Monitoring\Models\ApiProvider;
use App\Models\ParticipantProfile;
use App\Models\User;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Throwable;

/**
 * Menyimpan satu data pengguna Metabase ke database lokal. Metabase adalah sumber utama:
 * nilainya menimpa data lokal, kecuali kolom yang kosong di Metabase. Password, peran, dan
 * status akun tetap dikelola di aplikasi ini.
 */
class MetabaseUserSyncService
{
    private ?string $unusablePassword = null;

    public function __construct(private readonly MetabaseClient $client) {}

    /**
     * Mengambil ulang data satu akun yang sudah terhubung, dengan satu request ke Metabase.
     *
     * @return array{user: User, created: bool, changed: list<string>}
     */
    public function refresh(User $user, ?int $triggeredBy = null): array
    {
        $externalId = $user->metabaseMapping?->external_id;

        if ($externalId === null) {
            throw new MetabaseSyncException('Akun ini belum terhubung ke Metabase.');
        }

        $source = $this->client->fetchUser($externalId);

        if ($source === null) {
            throw new MetabaseSyncException('Pengguna tidak ditemukan di Metabase. Data lokal tidak diubah.');
        }

        return $this->sync($source, $triggeredBy);
    }

    /**
     * Memastikan responden jadwal punya akun portal dengan peran yang sesuai. Data diri akun admin
     * dan akun yang bentrok tidak disentuh. Data pelengkap yang bermasalah tidak boleh menggagalkan akunnya.
     *
     * @param  array<string, scalar|null>  $source
     * @return array{user: User|null, created: bool} user null jika akunnya tidak dapat dibuat atau dihubungkan
     */
    public function ensureRespondent(ApiProvider $provider, array $source, RoleName $role): array
    {
        $result = null;
        $source = $this->withoutInvalidDetails($source);

        foreach ([$source, Arr::except($source, 'exam_number'), Arr::only($source, ['id', 'name', 'email', 'nip', 'nik', 'institution']), Arr::only($source, ['id', 'name', 'email'])] as $attempt) {
            try {
                $result = $this->store($provider, $this->validated($attempt), $role);

                break;
            } catch (MetabaseSyncException) {
                continue;
            }
        }

        if ($result === null) {
            return ['user' => null, 'created' => false];
        }

        if (! $result['user']->hasAdminRole() && ! $result['user']->hasRole($role->value)) {
            $result['user']->assignRole(Role::findOrCreate($role->value, 'web'));
        }

        return ['user' => $result['user'], 'created' => $result['created']];
    }

    /**
     * @param  array<string, scalar|null>  $source  satu baris hasil MetabaseClient
     * @return array{user: User, created: bool, changed: list<string>}
     */
    public function sync(array $source, ?int $triggeredBy = null): array
    {
        $provider = ApiProvider::query()->firstOrCreate(
            ['code' => MetabaseClient::PROVIDER_CODE],
            ['name' => Str::headline(MetabaseClient::PROVIDER_CODE)],
        );
        $syncLog = ApiSyncLog::query()->create([
            'provider_id' => $provider->id,
            'status' => 'running',
            'started_at' => now(),
            'triggered_by' => $triggeredBy,
        ]);

        try {
            $data = $this->validated($source);
            $result = DB::transaction(fn (): array => $this->store($provider, $data));
        } catch (Throwable $exception) {
            $syncLog->update([
                'status' => 'failed',
                // Pesan exception database memuat nilai kolom, jadi hanya pesan milik sendiri yang dicatat.
                'message' => $exception instanceof MetabaseSyncException ? $exception->getMessage() : 'Kegagalan internal: '.class_basename($exception),
                'finished_at' => now(),
            ]);

            throw $exception;
        }

        $syncLog->update([
            'status' => 'success',
            'actors_synced' => 1,
            'message' => match (true) {
                $result['created'] => 'Akun baru dibuat dari Metabase.',
                $result['changed'] === [] => 'Tidak ada perubahan dari Metabase.',
                default => 'Kolom diperbarui: '.implode(', ', $result['changed']).'.',
            },
            'finished_at' => now(),
        ]);

        return $result;
    }

    /**
     * Satu kolom pelengkap yang salah isi, misalnya tanggal lahir, tidak boleh ikut mengosongkan kolom lain.
     *
     * @param  array<string, scalar|null>  $source
     * @return array<string, scalar|null>
     */
    private function withoutInvalidDetails(array $source): array
    {
        $invalid = $this->validator($this->normalized($source))->errors()->keys();

        return Arr::except($source, array_diff($invalid, ['id', 'name', 'email']));
    }

    /**
     * @param  array<string, scalar|null>  $source
     * @return array<string, scalar|null>
     */
    private function validated(array $source): array
    {
        $data = $this->normalized($source);
        $validator = $this->validator($data);

        if ($validator->fails()) {
            throw new MetabaseSyncException('Data Metabase tidak valid pada kolom: '.implode(', ', $validator->errors()->keys()).'.');
        }

        return $data;
    }

    /**
     * @param  array<string, scalar|null>  $source
     * @return array<string, scalar|null>
     */
    private function normalized(array $source): array
    {
        $data = array_map(static function (mixed $value): mixed {
            $value = is_string($value) ? trim($value) : $value;

            return $value === '' ? null : $value;
        }, $source);

        foreach (['id', 'name', 'email', 'handphone', 'nip', 'nik', 'nrp', 'last_education', 'exam_number', 'employment', 'institution'] as $column) {
            $data[$column] = isset($data[$column]) ? (string) $data[$column] : null;
        }

        $data['email'] = $data['email'] === null ? null : Str::lower($data['email']);
        $data['gender'] = Gender::tryFrom((int) ($data['gender'] ?? 0))?->value;
        $data['birth_date'] ??= null;

        return $data;
    }

    /**
     * @param  array<string, scalar|null>  $data
     */
    private function validator(array $data): ValidatorContract
    {
        return Validator::make($data, [
            'id' => ['required', 'regex:/^[0-9]+$/', 'max:100'],
            'name' => ['required', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'birth_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before:today'],
            'handphone' => ['nullable', 'max:30'],
            'institution' => ['nullable', 'max:255'],
            'nip' => ['nullable', 'max:191'],
            'nik' => ['nullable', 'max:20'],
            'nrp' => ['nullable', 'max:20'],
            'exam_number' => ['nullable', 'max:191'],
        ]);
    }

    /**
     * @param  array<string, scalar|null>  $data
     * @return array{user: User, created: bool, changed: list<string>}
     */
    private function store(ApiProvider $provider, array $data, RoleName $role = RoleName::Peserta): array
    {
        $mapping = ApiUserMapping::query()
            ->where('provider_id', $provider->id)
            ->where('external_id', $data['id'])
            ->first();
        $user = $mapping?->user ?? User::query()->where('email', $data['email'])->first();
        $isNew = $user === null;

        if ($user !== null && $mapping === null && ApiUserMapping::query()->where('provider_id', $provider->id)->where('user_id', $user->id)->exists()) {
            throw new MetabaseSyncException('Akun lokal dengan email ini sudah terhubung ke ID Metabase lain.');
        }

        // Akses admin tidak boleh bergantung pada data luar: akun admin tidak dihubungkan lewat email.
        if ($user !== null && $mapping === null && $user->hasAdminRole()) {
            throw new MetabaseSyncException('Email ini milik akun admin. Akun admin tidak dihubungkan ke Metabase.');
        }

        // Akun terhubung yang kemudian menjadi admin tetap memakai email login lokalnya.
        if ($user?->hasAdminRole()) {
            $data['email'] = $user->email;
        }

        if (User::query()->where('email', $data['email'])->when($user, fn ($query) => $query->whereKeyNot($user->id))->exists()) {
            throw new MetabaseSyncException('Email dari Metabase sudah dipakai akun lokal lain.');
        }

        if ($data['exam_number'] !== null
            && ParticipantProfile::query()->where('exam_number', $data['exam_number'])->when($user, fn ($query) => $query->where('user_id', '!=', $user->id))->exists()) {
            throw new MetabaseSyncException('Nomor ujian sudah dipakai profil lain di database lokal.');
        }

        $user ??= $this->createUser($data, $role);

        if ($user->email !== $data['email']) {
            $user->forceFill(['email_verified_at' => null]);
        }

        $changedOnUser = $this->overwrite($user, [
            'name' => $data['name'],
            'email' => $data['email'],
            'birth_date' => $data['birth_date'],
            'phone' => $data['handphone'],
            'institution' => $data['institution'],
            'identity_number' => $data['nip'] ?? $data['nik'],
        ]);

        $profile = ParticipantProfile::query()->firstOrNew(['user_id' => $user->id]);

        $changedOnProfile = $this->overwrite($profile, [
            'nip' => $data['nip'],
            'nik' => $data['nik'],
            'nrp' => $data['nrp'],
            'gender' => $data['gender'],
            'last_education' => $data['last_education'],
            'exam_number' => $data['exam_number'],
            'employment' => $data['employment'],
        ]);

        ApiUserMapping::query()->updateOrCreate(
            ['provider_id' => $provider->id, 'external_id' => $data['id']],
            ['user_id' => $user->id, 'last_synced_at' => now()],
        );

        return ['user' => $user, 'created' => $isNew, 'changed' => [...$changedOnUser, ...$changedOnProfile]];
    }

    /**
     * Password acak yang tidak diketahui siapa pun: pemilik akun masuk pertama kali lewat password
     * sementara (NIK, NIP, NRP, atau nomor ujian), "Lupa password", atau Google. Hash dipakai ulang agar menyimpan banyak peserta tetap cepat.
     *
     * @param  array<string, scalar|null>  $data
     */
    private function createUser(array $data, RoleName $role): User
    {
        Role::findOrCreate($role->value, 'web');

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $this->unusablePassword ??= Hash::make(Str::random(40)),
            'account_status' => 'approved',
            'approved_at' => now(),
        ]);
        $user->forceFill(['uses_temporary_password' => true])->save();
        $user->syncRoles([$role->value]);

        return $user;
    }

    /**
     * @param  array<string, scalar|null>  $values
     * @return list<string> kolom yang nilainya berubah
     */
    private function overwrite(Model $model, array $values): array
    {
        $model->fill(array_filter($values, static fn (mixed $value): bool => $value !== null));
        $changed = array_values(array_intersect(array_keys($values), array_keys($model->getDirty())));
        $model->save();

        return $changed;
    }
}
