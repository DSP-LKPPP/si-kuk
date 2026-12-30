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
     * Kolom jumlah hadir di PPSDM sering berisi jumlah terdaftar, padahal keterangan dan fisik BAP mencatat ada
     * yang tidak hadir. Peserta yang tidak pernah mengerjakan ujian karena itu dikeluarkan dari jumlahnya.
     */
    public function actualAttended(): ?int
    {
        $registered = $this->registered();
        $absent = $this->assessmentSession?->absentFromExamCount() ?? 0;

        if ($registered === null || $this->attended === null || $absent === 0) {
            return $this->attended;
        }

        return max(0, min($this->attended, $registered - $absent));
    }

    /**
     * Nilai terendah 0 di PPSDM berasal dari peserta yang tidak ikut ujian, bukan nilai seseorang.
     */
    public function actualLowestScore(): ?int
    {
        if ($this->lowest_score !== 0 || ($this->assessmentSession?->absentFromExamCount() ?? 0) === 0) {
            return $this->lowest_score;
        }

        $lowest = $this->assessmentSession->participantMembers()->min('exam_score');

        return $lowest === null ? null : (int) $lowest;
    }

    /**
     * Null jika BAP mencatat lebih banyak yang hadir daripada yang terdaftar.
     */
    public function absent(): ?int
    {
        $registered = $this->registered();
        $attended = $this->actualAttended();

        return $registered === null || $attended === null || $attended > $registered ? null : $registered - $attended;
    }

    public function attendanceRate(): ?float
    {
        return $this->absent() === null ? null : self::percentage($this->actualAttended(), $this->registered());
    }

    public function absenceRate(): ?float
    {
        return self::percentage($this->absent(), $this->registered());
    }

    /**
     * Hadir tetapi tidak lulus, di luar peserta yang didiskualifikasi.
     */
    public function failed(): ?int
    {
        $attended = $this->actualAttended();
        $failed = $attended === null || $this->passed === null ? null : $attended - $this->passed - ($this->disqualified ?? 0);

        return $failed === null || $failed < 0 ? null : $failed;
    }

    /**
     * Dihitung dari peserta yang hadir agar sejalan dengan persentase tidak lulus; angka BAP sudah dibulatkan.
     */
    public function passRate(): ?float
    {
        return self::percentage($this->passed, $this->actualAttended()) ?? ($this->pass_percentage !== null ? (float) $this->pass_percentage : null);
    }

    public function failureRate(): ?float
    {
        return self::percentage($this->failed(), $this->actualAttended());
    }

    public function disqualifiedRate(): ?float
    {
        return self::percentage($this->disqualified, $this->actualAttended());
    }

    public static function withRate(?int $count, ?float $rate): ?string
    {
        if ($count === null) {
            return null;
        }

        return number_format($count, 0, ',', '.').($rate !== null ? ' / '.str_replace('.', ',', (string) $rate).'%' : '');
    }

    private static function percentage(?int $count, ?int $total): ?float
    {
        return $count === null || $total === null || $total === 0 ? null : round($count / $total * 100, 1);
    }
}
