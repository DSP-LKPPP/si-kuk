<?php

declare(strict_types=1);

namespace App\Filament\Resources\AssessmentSessions\Schemas;

use App\Enums\Assessment\TukType;
use App\Filament\Resources\AssessmentSessions\Tables\SessionRespondentTableRecords;
use App\Models\AssessmentSession;
use App\Models\AssessmentSessionSlot;
use App\Models\SurveySubmission;
use App\Support\RespondentType;
use Carbon\CarbonInterface;
use Filament\Actions\Action;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

/**
 * Susunan dan istilahnya mengikuti halaman kegiatan di PPSDM.
 */
class AssessmentSessionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            self::activitySection(),
            self::questionnaireSection(),
            self::slotSection(),
        ]);
    }

    private static function activitySection(): Section
    {
        return Section::make('Data Kegiatan')
            ->icon('heroicon-o-clipboard-document-check')
            ->description(fn (AssessmentSession $record): ?string => $record->isManagedByMetabase()
                ? 'Data dari PPSDM. Terkunci di sini dan hanya berubah lewat penarikan dari Metabase.'
                : null)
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

    /**
     * Satu-satunya bagian yang datanya milik aplikasi ini, jadi dapat diubah langsung dari halaman detail.
     */
    private static function questionnaireSection(): Section
    {
        return Section::make('Kuesioner')
            ->key('kuesioner')
            ->icon('heroicon-o-pencil-square')
            ->description('Diatur di aplikasi ini dan tidak berubah saat jadwal ditarik ulang.')
            ->columns(['default' => 1, 'sm' => 3])
            ->headerActions([
                Action::make('manage_questionnaire')
                    ->label('Atur Kuesioner')
                    ->icon('heroicon-o-pencil-square')
                    ->authorize(fn (AssessmentSession $record): bool => Gate::allows('update', $record))
                    ->modalHeading('Atur Kuesioner')
                    ->modalDescription('Berlaku untuk peserta, pengawas, dan penyelenggara pada kegiatan ini.')
                    ->modalSubmitActionLabel('Simpan')
                    ->modalWidth('lg')
                    ->fillForm(fn (AssessmentSession $record): array => [
                        'status' => $record->status,
                        'questionnaire_deadline_at' => $record->questionnaire_deadline_at,
                    ])
                    ->schema(AssessmentSessionForm::questionnaireFields())
                    ->action(function (AssessmentSession $record, array $data): void {
                        $record->update(Arr::only($data, ['status', 'questionnaire_deadline_at']));

                        Notification::make()->success()->title('Pengaturan kuesioner disimpan')->send();
                    }),
            ])
            ->schema([
                TextEntry::make('status')
                    ->label('Status kuesioner')
                    ->badge()
                    ->state(fn (AssessmentSession $record): ?string => $record->status === 'open' && $record->questionnaire_closes_at?->isPast() ? 'expired' : $record->status)
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'scheduled' => 'Terjadwal',
                        'open' => 'Dibuka',
                        'closed' => 'Ditutup',
                        'expired' => 'Masa pengisian berakhir',
                        'cancelled' => 'Dibatalkan',
                        default => 'Draft',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'open' => 'success',
                        'scheduled' => 'warning',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
                TextEntry::make('starts_at')
                    ->label('Mulai bisa diisi')
                    ->dateTime('d M Y, H:i')
                    ->helperText('Mengikuti waktu mulai ujian.')
                    ->placeholder('Sejak status Dibuka'),
                TextEntry::make('questionnaire_closes_at')
                    ->label('Kuesioner ditutup')
                    ->dateTime('d M Y, H:i')
                    ->helperText(fn (AssessmentSession $record): ?string => match (true) {
                        $record->questionnaire_deadline_at !== null => 'Diatur admin.',
                        $record->ends_at !== null => 'Otomatis, '.AssessmentSession::QUESTIONNAIRE_OPEN_DAYS_AFTER_EXAM.' hari setelah ujian selesai. Peserta yang belum mengisi tetap bisa mengisi susulan.',
                        default => null,
                    })
                    ->placeholder('Tanpa batas waktu'),
                TextEntry::make('responses')
                    ->label('Sudah mengisi')
                    ->badge()
                    ->state(self::responseSummary(...))
                    ->helperText('Jawabannya dibuka dari tombol Lihat jawaban di daftar orang.')
                    ->placeholder('Belum ada orang yang terdaftar')
                    ->columnSpanFull(),
            ]);
    }

    /**
     * @return list<string>
     */
    private static function responseSummary(AssessmentSession $record): array
    {
        return collect($record->allowedAudiences())
            ->map(static fn (string $type): array => ['type' => $type, ...SessionRespondentTableRecords::responseCounts($record, $type)])
            ->where('total', '>', 0)
            ->map(static fn (array $counts): string => RespondentType::label($counts['type'])." {$counts['filled']} dari {$counts['total']}")
            ->values()
            ->all();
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
