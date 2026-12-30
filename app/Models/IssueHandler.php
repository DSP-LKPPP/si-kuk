<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\IssueHandlerFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Orang atau tim yang menangani kendala ujian. PPSDM tidak mencatatnya, jadi namanya berasal dari kuesioner,
 * hasil import, atau diisi admin, lalu bisa ditautkan ke akun.
 */
class IssueHandler extends Model
{
    /** @use HasFactory<IssueHandlerFactory> */
    use HasFactory;

    protected $fillable = ['name', 'user_id', 'is_selectable'];

    protected function casts(): array
    {
        return ['aliases' => 'array', 'is_selectable' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $handler): void {
            $handler->name = Str::squish($handler->name);
            $handler->name_key = self::keyFor($handler->name);

            if ($handler->exists && $handler->isDirty('name_key')) {
                $handler->aliases = [...($handler->aliases ?? []), (string) $handler->getOriginal('name_key')];
            }
            $handler->aliases = array_values(array_unique(array_diff($handler->aliases ?? [], [$handler->name_key]))) ?: null;
        });

        // Laporan mengelompokkan kendala menurut nama, jadi nama di kendala mengikuti daftar ini.
        static::updated(function (self $handler): void {
            if ($handler->wasChanged('name')) {
                $handler->issues()->update(['issue_handler_name' => $handler->name]);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function issues(): HasMany
    {
        return $this->hasMany(SurveySubmissionIssue::class);
    }

    public static function keyFor(string $name): string
    {
        return Str::lower(Str::squish($name));
    }

    /**
     * Cari penangan dari namanya, termasuk nama lama dan nama yang sudah digabung, atau catat sebagai penangan baru.
     * Nama pengawas yang bertugas di jadwalnya langsung tertaut ke akun pengawas itu.
     */
    public static function resolve(string $name, ?AssessmentSession $session = null): self
    {
        $key = self::keyFor($name);
        $userId = $session?->proctorAccountId($name);

        if ($userId !== null && ($linked = self::query()->firstWhere('user_id', $userId))) {
            return $linked;
        }

        $handler = self::query()
            ->where(fn (Builder $names): Builder => $names->where('name_key', $key)->orWhereJsonContains('aliases', $key))
            ->when($userId !== null, fn (Builder $handlers): Builder => $handlers->whereNull('user_id'))
            ->orderByRaw('name_key = ? desc', [$key])
            ->orderBy('id')
            ->first() ?? new self(['name' => $name]);

        if ($userId !== null) {
            $handler->user_id = $userId;
        }
        if ($handler->isDirty() || ! $handler->exists) {
            $handler->save();
        }

        return $handler;
    }

    /**
     * Tautkan ke akun; nama yang tampil mengikuti akunnya dan nama lama tetap dikenali.
     */
    public function linkTo(User $user): void
    {
        $this->update(['user_id' => $user->id, 'name' => $user->name]);
    }

    /**
     * Pindahkan semua kendala ke penangan lain; nama ini selanjutnya dikenali sebagai penangan tersebut.
     */
    public function mergeInto(self $target): void
    {
        DB::transaction(function () use ($target): void {
            $this->issues()->update(['issue_handler_id' => $target->id, 'issue_handler_name' => $target->name]);
            $userId = $target->user_id ?? $this->user_id;
            $aliases = [...($target->aliases ?? []), $this->name_key, ...($this->aliases ?? [])];
            $isSelectable = $target->is_selectable || $this->is_selectable;
            $this->delete();

            $target->forceFill(['aliases' => $aliases, 'user_id' => $userId, 'is_selectable' => $isSelectable])->save();
        });
    }
}
