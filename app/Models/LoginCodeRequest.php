<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Security\LoginCodeRequestStatus;
use Database\Factories\LoginCodeRequestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Permintaan kode masuk dari halaman masuk. Siapa pun bisa mengetik email siapa pun, jadi permintaan
 * ini bukan bukti bahwa pengirimnya pemilik akun.
 */
class LoginCodeRequest extends Model
{
    /** @use HasFactory<LoginCodeRequestFactory> */
    use HasFactory;

    /** Permintaan yang lebih lama dianggap sudah ditinggalkan. */
    public const int VALID_MINUTES = 60;

    protected $fillable = ['email', 'user_id', 'status', 'ip_address', 'handled_by', 'handled_at'];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return [
            'status' => LoginCodeRequestStatus::class,
            'handled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /**
     * @param  Builder<LoginCodeRequest>  $query
     * @return Builder<LoginCodeRequest>
     */
    public function scopeRecent(Builder $query): Builder
    {
        return $query->where('created_at', '>', now()->subMinutes(self::VALID_MINUTES));
    }

    /**
     * @param  Builder<LoginCodeRequest>  $query
     * @return Builder<LoginCodeRequest>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->recent()->where('status', LoginCodeRequestStatus::Pending);
    }
}
