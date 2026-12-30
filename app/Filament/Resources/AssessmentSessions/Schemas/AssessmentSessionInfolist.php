<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\Schemas;

use App\Enums\Assessment\TukType;
use App\Models\AssessmentSession;
use App\Models\AssessmentSessionSlot;
use App\Models\SurveySubmission;
use Carbon\CarbonInterface;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;

/**
 * Susunan dan istilahnya mengikuti halaman kegiatan di PPSDM.
 */
class AssessmentSessionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            self::activitySection(),
            self::slotSection(),
        ]);
    }

    private static function activitySection(): Section
    {
        return Section::make('Data Kegiatan')
            ->icon('heroicon-o-clipboard-document-check')
            ->columns(['default' => 1, 'sm' => 2, 'xl' => 4])
            ->schema([
                TextEntry::make('name')
                    ->label('Pelaksana Uji Kompetensi')
                    ->weight(FontWeight::Bold)
                    ->columnSpan(['default' => 1, 'sm' => 2]),
                TextEntry::make('exam_scheme')
                    ->label('Skema Ujian')
                    ->state(fn (AssessmentSession $record): ?string => $record->examSchemeLabel())
                    ->placeholder('—'),
                TextEntry::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'scheduled' => 'Terjadwal',
                        'open' => 'Dibuka',
                        'closed' => 'Ditutup',
                        'cancelled' => 'Dibatalkan',
                        default => 'Draft',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'open' => 'success',
                        'scheduled' => 'warning',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
                TextEntry::make('delivery_mode')
                    ->label('Jenis TUK')
                    ->badge()
                    ->color(fn (?string $state): string => TukType::colorFor($state))
                    ->formatStateUsing(fn (?string $state): string => TukType::labelFor($state)),
                TextEntry::make('location')
                    ->label('Tempat Uji Kompetensi')
                    ->state(fn (AssessmentSession $record): ?string => $record->displayLocation() ?? $record->report?->location)
                    ->helperText(fn (AssessmentSession $record): ?string => match (true) {
                        filled($record->location_detail) => 'Diisi admin.',
                        blank($record->location) && filled($record->report?->location) => 'Dari BAP, karena kosong di data jadwal.',
                        default => null,
                    })
                    ->placeholder('Belum diisi di data jadwal')
                    ->columnSpan(['default' => 1, 'sm' => 2, 'xl' => 3]),
                TextEntry::make('schedule')
                    ->label('Waktu Pelaksanaan')
                    ->state(self::scheduleLabel(...))
                    ->placeholder('Belum diatur'),
                TextEntry::make('questionnaire_closes_at')
                    ->label('Kuesioner ditutup')
                    ->dateTime('d M Y, H:i')
                    ->placeholder('Tanpa batas waktu'),
                TextEntry::make('attendance')
                    ->label('Peserta terdaftar / hadir')
                    ->state(fn (AssessmentSession $record): string => ($record->registered_participants ?? '—').' / '.($record->present_participants ?? '—'))
                    ->helperText(function (AssessmentSession $record): ?string {
                        $absent = $record->absentFromExamCount();
                        $reported = $record->report?->attended;

                        return match (true) {
                            $absent === 0 => null,
                            $reported !== null && $reported !== $record->present_participants => "PPSDM menulis {$reported} hadir, padahal {$absent} peserta tidak ikut ujian.",
                            default => "{$absent} peserta tidak ikut ujian menurut hasil ujiannya.",
                        };
                    }),
                TextEntry::make('source')
                    ->label('Sumber data')
                    ->badge()
                    ->state(fn (AssessmentSession $record): string => $record->isManagedByMetabase() ? 'Metabase' : 'Manual')
                    ->color(fn (string $state): string => $state === 'Metabase' ? 'info' : 'gray')
                    ->helperText(fn (AssessmentSession $record): ?string => $record->metabaseMapping?->last_synced_at !== null
                        ? 'Diperbarui '.$record->metabaseMapping->last_synced_at->diffForHumans()
                        : null),
                TextEntry::make('attendance_notes')
                    ->label('Catatan kehadiran')
                    ->visible(fn (AssessmentSession $record): bool => filled($record->attendance_notes))
                    ->columnSpanFull(),
            ]);
    }

    private static function slotSection(): Section
    {
        return Section::make('Data Sesi Ujian')
            ->icon('heroicon-o-clock')
            ->visible(fn (AssessmentSession $record): bool => $record->slots->isNotEmpty())
            ->schema([
                RepeatableEntry::make('slots')
                    ->hiddenLabel()
                    ->table([
                        TableColumn::make('Nama Sesi'),
                        TableColumn::make('Tanggal'),
                        TableColumn::make('Waktu'),
                        TableColumn::make('Peserta / Kuota'),
                        TableColumn::make('Sudah Mengisi Kuesioner'),
                    ])
                    ->schema([
                        TextEntry::make('name')
                            ->weight(FontWeight::Bold)
                            ->placeholder('Sesi ujian')
                            ->color(fn (AssessmentSessionSlot $record): ?string => $record->is_cancelled ? 'danger' : null)
                            ->formatStateUsing(fn (string $state, AssessmentSessionSlot $record): string => $state.($record->is_cancelled ? ' (dibatalkan)' : '')),
                        TextEntry::make('starts_at')->date('d M Y')->placeholder('—'),
                        TextEntry::make('time')->state(fn (AssessmentSessionSlot $record): ?string => $record->timeLabel())->placeholder('—'),
                        TextEntry::make('participants')
                            ->state(fn (AssessmentSessionSlot $record): string => $record->members()->where('role', 'peserta')->count().' / '.($record->capacity ?? '—')),
                        TextEntry::make('responses')
                            ->badge()
                            ->color('primary')
                            ->state(self::submittedCount(...)),
                    ]),
            ]);
    }

    private static function submittedCount(AssessmentSessionSlot $record): int
    {
        return SurveySubmission::query()
            ->where('assessment_session_id', $record->assessment_session_id)
            ->where('respondent_type', 'peserta')
            ->whereIn('status', ['submitted', 'completed'])
            ->whereIn('user_id', $record->members()->where('role', 'peserta')->whereNotNull('user_id')->select('user_id'))
            ->distinct()
            ->count('user_id');
    }

    private static function scheduleLabel(AssessmentSession $record): ?string
    {
        if ($record->starts_at === null) {
            return $record->metadata['assessment_date'] ?? null;
        }

        return self::timeRange($record->starts_at, $record->ends_at);
    }

    private static function timeRange(?CarbonInterface $start, ?CarbonInterface $end): ?string
    {
        if ($start === null) {
            return null;
        }

        return $start->translatedFormat('d M Y, H:i').match (true) {
            $end === null => '',
            $start->isSameDay($end) => ' – '.$end->format('H:i'),
            default => ' – '.$end->translatedFormat('d M Y, H:i'),
        };
    }
}
