<?php

declare(strict_types=1);

namespace App\Filament\Pages\Concerns;

use App\Support\ReportCache;
use Livewire\Attributes\Renderless;

/**
 * Tombol "Perbarui data" pada halaman laporan. Data terbaru dihitung dulu, lalu halaman dimuat ulang
 * dengan filter yang sama karena grafik dan kalender digambar saat halaman dibuka.
 */
trait RefreshesReportData
{
    #[Renderless]
    public function refreshReportData(): void
    {
        ReportCache::requireFresh();
        $this->getViewData();
        $this->js('window.location.reload()');
    }
}
