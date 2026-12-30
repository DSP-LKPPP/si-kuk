<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Berita Acara Pelaksanaan (BAP) dari PPSDM: data final setelah ujian, mendampingi data jadwal.
 */
class AssessmentSessionReport extends Model
{
    protected $fillable = [
        'assessment_session_id',
        'external_id',
        'proctor_names',
        'location',
        'starts_at',
        'ends_at',
        'attended',
        'passed',
        'disqualified',
        'highest_score',
        'lowest_score',
        'pass_percentage',
        'notes',
        'source_count',
        'reported_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'attended' => 'integer',
            'passed' => 'integer',
            'disqualified' => 'integer',
            'highest_score' => 'integer',
            'lowest_score' => 'integer',
            'pass_percentage' => 'integer',
            'source_count' => 'integer',
            'reported_at' => 'datetime',
        ];
    }

    public function assessmentSession(): BelongsTo
    {
        return $this->belongsTo(AssessmentSession::class);
    }

    public function registered(): ?int
    {
        return $this->assessmentSession?->registered_participants;
    }

    /**
     * Null jika BAP mencatat lebih banyak yang hadir daripada yang terdaftar.
     */
    public function absent(): ?int
    {
        $registered = $this->registered();

        return $registered === null || $this->attended === null || $this->attended > $registered ? null : $registered - $this->attended;
    }

    public function attendanceRate(): ?float
    {
        return $this->absent() === null ? null : self::percentage($this->attended, $this->registered());
    }

    public function absenceRate(): ?float
    {
        return self::percentage($this->absent(), $this->registered());
    }

    /**
     * Persentase yang tertulis di BAP, atau dihitung dari jumlah lulus dan hadir jika tidak ditulis.
     */
    public function passRate(): ?float
    {
        return $this->pass_percentage !== null ? (float) $this->pass_percentage : self::percentage($this->passed, $this->attended);
    }

    public static function withRate(?int $count, ?float $rate): ?string
    {
        if ($count === null) {
            return null;
        }

        return number_format($count, 0, ',', '.').($rate !== null ? ' ('.str_replace('.', ',', (string) $rate).'%)' : '');
    }

    private static function percentage(?int $count, ?int $total): ?float
    {
        return $count === null || $total === null || $total === 0 ? null : round($count / $total * 100, 1);
    }
}
