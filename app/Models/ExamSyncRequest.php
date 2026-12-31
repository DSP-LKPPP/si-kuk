<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Assessment\ExamScheme;
use App\Enums\Assessment\ExamSyncStatus;
use Database\Factories\ExamSyncRequestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Pengajuan dari orang yang ujiannya belum ada di aplikasi, misalnya karena Metabase sedang down. Data
 * ujiannya diketik sendiri, lalu dicocokkan dengan data PPSDM begitu datanya tersedia.
 */
class ExamSyncRequest extends Model
{
    /** @use HasFactory<ExamSyncRequestFactory> */
    use HasFactory;

    /** Metabase tidak menjawab. */
    public const RESULT_UNREACHABLE = 'unreachable';

    /** Data tanggal itu baru sebagian yang diambil. */
    public const RESULT_PARTIAL = 'partial';

    /** Data tanggal itu sudah lengkap, tetapi orangnya tidak ada. */
    public const RESULT_NOT_FOUND = 'not_found';

    public const USER_RETRY_HOURS = 24;

    protected $fillable = [
        'user_id',
        'respondent_type',
        'exam_scheme',
        'delivery_mode',
        'exam_date',
        'organizer_name',
        'identity_number',
        'status',
        'survey_submission_id',
        'assessment_session_id',
        'last_result',
        'note',
        'last_attempted_at',
        'user_attempted_at',
        'handled_by',
        'handled_at',
    ];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return [
            'exam_scheme' => ExamScheme::class,
            'exam_date' => 'date',
            'status' => ExamSyncStatus::class,
            'last_attempted_at' => 'datetime',
            'user_attempted_at' => 'datetime',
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

    public function submission(): BelongsTo
    {
        return $this->belongsTo(SurveySubmission::class, 'survey_submission_id');
    }

    public function assessmentSession(): BelongsTo
    {
        return $this->belongsTo(AssessmentSession::class);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', ExamSyncStatus::Pending);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [ExamSyncStatus::Pending, ExamSyncStatus::NeedsReview]);
    }

    /**
     * Kuesionernya sudah diisi dan tinggal menunggu data ujiannya.
     */
    public function isAwaitingExam(): bool
    {
        return $this->survey_submission_id !== null && $this->status->isOpen();
    }

    /**
     * Kapan pemiliknya boleh mencoba sync lagi, atau null jika boleh sekarang.
     */
    public function userRetryAt(): ?Carbon
    {
        $retryAt = $this->user_attempted_at?->copy()->addHours(self::USER_RETRY_HOURS);

        return $retryAt?->isFuture() ? $retryAt : null;
    }

    /**
     * Penjelasan untuk pemilik pengajuan.
     */
    public function statusMessage(): string
    {
        return match ($this->status) {
            ExamSyncStatus::Completed => $this->note ?: 'Data ujian Anda sudah terhubung dengan PPSDM.',
            ExamSyncStatus::Rejected => $this->note ?: 'Pengajuan ini tidak dapat dilanjutkan.',
            ExamSyncStatus::NeedsReview => $this->note ?: 'Data Anda sedang diperiksa pengelola.',
            ExamSyncStatus::Pending => match ($this->last_result) {
                self::RESULT_UNREACHABLE => 'Untuk saat ini data ujian belum bisa diambil karena layanan data PPSDM sedang tidak dapat diakses. '.self::nextStep(),
                self::RESULT_PARTIAL => 'Data ujian tanggal ini baru sebagian yang diambil. '.self::nextStep(),
                self::RESULT_NOT_FOUND => 'Layanan data PPSDM sudah aktif, tetapi nama Anda belum ditemukan pada tanggal ini. Pastikan email akun ini sama dengan email PPSDM Anda. Pengelola juga bisa menghubungkannya untuk Anda.',
                default => 'Menunggu data ujian dari PPSDM. '.self::nextStep(),
            },
        };
    }

    private static function nextStep(): string
    {
        return config('integrations.metabase.auto_sync')
            ? 'Sistem mencoba lagi otomatis setiap jam.'
            : 'Coba lagi secara berkala, sekali sehari. Pengajuan ini juga sudah masuk ke pengelola, yang akan membantu bila datanya sudah tersedia.';
    }
}
