<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Satu periode laporan IPS PBJ beserta periode pembandingnya. Periode yang terdiri atas bulan utuh
 * digeser per bulan kalender; rentang tanggal lain digeser sebanyak jumlah harinya.
 */
final readonly class IpsPbjPeriod
{
    public Carbon $from;

    public Carbon $to;

    /**
     * @param  'month'|'quarter'|'year'|'custom'  $mode
     */
    public function __construct(public string $mode, Carbon $from, Carbon $to)
    {
        $this->from = $from->copy()->startOfDay();
        $this->to = $to->copy()->endOfDay();
    }

    /**
     * @param  string  $month  Bulan berformat Y-m.
     */
    public static function month(string $month): self
    {
        $from = Carbon::createFromFormat('!Y-m', $month);

        return new self('month', $from, $from->copy()->endOfMonth());
    }

    public function label(): string
    {
        return match ($this->mode) {
            'month' => $this->from->translatedFormat('F Y'),
            'quarter' => $this->quarterLabel(),
            'year' => 'Tahun '.$this->from->year,
            default => $this->from->translatedFormat('j M Y').' – '.$this->to->translatedFormat('j M Y'),
        };
    }

    public function shortLabel(): string
    {
        return match ($this->mode) {
            'month' => $this->from->translatedFormat('M Y'),
            'year' => (string) $this->from->year,
            default => $this->label(),
        };
    }

    /**
     * Periode dengan panjang sama, sebanyak $steps periode sebelum periode ini.
     */
    public function previous(int $steps = 1): self
    {
        $months = $this->wholeMonths();
        if ($months !== null) {
            return $this->shiftMonths($months * $steps, $months);
        }

        $days = ((int) $this->from->diffInDays($this->to->copy()->startOfDay()) + 1) * $steps;

        return new self($this->mode, $this->from->copy()->subDays($days), $this->to->copy()->subDays($days));
    }

    public function sameLastYear(): self
    {
        $months = $this->wholeMonths();

        return $months !== null
            ? $this->shiftMonths(12, $months)
            : new self($this->mode, $this->from->copy()->subYearNoOverflow(), $this->to->copy()->subYearNoOverflow());
    }

    /**
     * @param  list<string>  $months  Daftar bulan berformat Y-m.
     */
    public function overlapsAnyMonth(array $months): bool
    {
        $first = $this->from->format('Y-m');
        $last = $this->to->format('Y-m');

        return collect($months)->contains(fn (string $month): bool => $month >= $first && $month <= $last);
    }

    private function shiftMonths(int $shift, int $length): self
    {
        $from = $this->from->copy()->subMonthsNoOverflow($shift);

        return new self($this->mode, $from, $from->copy()->addMonthsNoOverflow($length - 1)->endOfMonth());
    }

    /**
     * Jumlah bulan kalender utuh dalam periode; null bila periode tidak tepat awal–akhir bulan.
     */
    private function wholeMonths(): ?int
    {
        if ($this->from->day !== 1 || ! $this->to->isLastOfMonth()) {
            return null;
        }

        return ($this->to->year - $this->from->year) * 12 + $this->to->month - $this->from->month + 1;
    }

    private function quarterLabel(): string
    {
        $quartersByYear = [];
        for ($quarter = $this->from->copy(); $quarter->lte($this->to); $quarter->addMonthsNoOverflow(3)) {
            $quartersByYear[$quarter->year][] = 'TW '.$quarter->quarter;
        }

        return implode(' + ', array_map(
            fn (array $quarters, int $year): string => implode(' + ', $quarters).' '.$year,
            $quartersByYear,
            array_keys($quartersByYear),
        ));
    }
}
