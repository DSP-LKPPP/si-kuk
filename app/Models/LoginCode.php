<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Security\LoginCodeStatus;
use Database\Factories\LoginCodeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Kode masuk yang dibuat admin saat email tidak bisa dikirim. Barisnya tidak dihapus karena menjadi
 * catatan siapa membuat kode untuk siapa. Kode dicocokkan lewat hash; salinan terenkripsinya hanya
 * untuk ditampilkan kepada admin, lihat LoginCodeService::visibleCode().
 *
 * @property Carbon $expires_at
 */
class LoginCode extends Model
{
    /** @use HasFactory<LoginCodeFactory> */
    use HasFactory;

    protected $fillable = [
        'email', 'user_id', 'code_hash', 'code_encrypted', 'failed_attempts', 'created_by', 'expires_at', 'used_at', 'locked_at', 'replaced_at', 'last_ip',
    ];

    protected $hidden = ['code_hash', 'code_encrypted'];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'created_by' => 'integer',
            'failed_attempts' => 'integer',
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'locked_at' => 'datetime',
            'replaced_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function status(): LoginCodeStatus
    {
        return match (true) {
            $this->used_at !== null => LoginCodeStatus::Used,
            $this->locked_at !== null => LoginCodeStatus::Locked,
            $this->replaced_at !== null => LoginCodeStatus::Replaced,
            $this->expires_at->isPast() => LoginCodeStatus::Expired,
            default => LoginCodeStatus::Active,
        };
    }

    public function secondsLeft(): int
    {
        return max(0, (int) ceil(now()->diffInSeconds($this->expires_at)));
    }

    /**
     * Hanya kode terakhir milik email itu yang bisa diganti; perlu scopeWithLatestId().
     */
    public function canBeReissued(): bool
    {
        return (int) $this->latest_id === $this->getKey()
            && in_array($this->status(), [LoginCodeStatus::Locked, LoginCodeStatus::Expired], true);
    }

    /**
     * @param  Builder<LoginCode>  $query
     * @return Builder<LoginCode>
     */
    public function scopeWithLatestId(Builder $query): Builder
    {
        return $query->addSelect(['login_codes.*', 'latest_id' => fn ($latest) => $latest->from('login_codes as latest')
            ->selectRaw('max(latest.id)')
            ->whereColumn('latest.email', 'login_codes.email')]);
    }

    /**
     * Belum dipakai, hangus, atau diganti. Bisa saja sudah kedaluwarsa.
     *
     * @param  Builder<LoginCode>  $query
     * @return Builder<LoginCode>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('used_at')->whereNull('locked_at')->whereNull('replaced_at');
    }

    /**
     * Kode terakhir milik email itu hangus dalam 24 jam terakhir dan admin belum membuat gantinya.
     *
     * @param  Builder<LoginCode>  $query
     * @return Builder<LoginCode>
     */
    public function scopeNeedsReplacement(Builder $query): Builder
    {
        return $query->where('locked_at', '>=', now()->subDay())
            ->whereNotExists(fn ($newer) => $newer->from('login_codes as newer')
                ->whereColumn('newer.email', 'login_codes.email')
                ->whereColumn('newer.id', '>', 'login_codes.id'));
    }
}
