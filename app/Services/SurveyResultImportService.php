<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\ImportSurveyResultsJob;
use App\Models\SurveyForm;
use App\Models\SurveyFormVersion;
use App\Models\SurveyImportBatch;
use App\Models\SurveyQuestion;
use App\Models\SurveySubmission;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class SurveyResultImportService
{
    public static function inspect(string $path, string $disk = 'local'): array
    {
        $data = SurveyFormImportService::readData($path, $disk);
        $questions = [];
        $scoreColumns = [];
        $metadataColumns = [];
        $textColumns = [];
        $emptyColumns = [];
        $valueProfiles = [];

        foreach ($data['headers'] as $index => $header) {
            $values = array_values(array_filter(array_map(fn ($row) => trim((string) ($row[$index] ?? '')), $data['rows']), fn ($v) => $v !== ''));
            $inferred = SurveyFormImportService::inferForResult($header, $values);
            $questions[] = $inferred;
            $valueCounts = [];
            foreach ($values as $value) {
                $key = 'value:'.$value;
                if (! isset($valueCounts[$key])) {
                    $valueCounts[$key] = ['value' => $value, 'count' => 0];
                }
                $valueCounts[$key]['count']++;
            }
            $distinctValues = array_values($valueCounts);
            $valueProfiles[] = [
                'source' => $header,
                'values' => array_slice($distinctValues, 0, 50),
                'distinct_count' => count($distinctValues),
                'omitted_distinct_count' => max(0, count($distinctValues) - 50),
                'omitted_answer_count' => array_sum(array_column(array_slice($distinctValues, 50), 'count')),
            ];

            $metadataTarget = self::metadataTargetForHeader($header);
            if ($metadataTarget !== null || self::isTimestampHeader(self::normalize($header)) || self::isNameHeader(self::normalize($header)) || self::isEmailHeader(self::normalize($header))) {
                $metadataColumns[] = ['label' => $header, 'filled' => count($values), 'target' => $metadataTarget ?? (self::isTimestampHeader(self::normalize($header)) ? 'timestamp' : (self::isEmailHeader(self::normalize($header)) ? 'respondent_email' : 'respondent_name'))];

                continue;
            }

            if ($values === []) {
                $emptyColumns[] = $header;
            } elseif (in_array($inferred['type'] ?? 'text', ['linear_scale', 'rating', 'number'], true)) {
                $numbers = array_values(array_filter(array_map(static fn ($value): ?float => is_numeric(str_replace(',', '.', $value)) ? (float) str_replace(',', '.', $value) : null, $values), static fn ($value): bool => $value !== null));
                if ($numbers !== []) {
                    $scoreColumns[] = [
                        'label' => $header,
                        'type' => $inferred['type'],
                        'count' => count($numbers),
                        'average' => round(array_sum($numbers) / count($numbers), 2),
                        'min' => min($numbers),
                        'max' => max($numbers),
                    ];
                } else {
                    $textColumns[] = $header;
                }
            } else {
                $textColumns[] = $header;
            }
        }

        $normalizedHeaders = array_map(fn (string $header): string => self::normalize($header), $data['headers']);
        $audienceHint = null;
        if (count(array_filter($normalizedHeaders, fn (string $header): bool => str_contains($header, 'pengawas ujian'))) >= 2) {
            $audienceHint = 'pengawas';
        } elseif (count(array_filter($normalizedHeaders, fn (string $header): bool => str_contains($header, 'pelaksana uji kompetensi'))) >= 2) {
            $audienceHint = 'pelaksana';
        }

        return [
            'headers' => $data['headers'],
            'total_rows' => $data['total_rows'],
            'questions' => $questions,
            'value_profiles' => $valueProfiles,
            'sample_rows' => array_slice($data['rows'], 0, 12),
            'analysis' => [
                'audience_hint' => $audienceHint,
                'column_count' => count($data['headers']),
                'row_count' => count($data['rows']),
                'metadata_count' => count($metadataColumns),
                'score_count' => count($scoreColumns),
                'text_count' => count($textColumns),
                'empty_count' => count($emptyColumns),
                'metadata_columns' => $metadataColumns,
                'score_columns' => $scoreColumns,
                'text_columns' => $textColumns,
                'empty_columns' => $emptyColumns,
            ],
        ];
    }

    public static function isNonQuestionHeader(string $header): bool
    {
        $normalized = self::normalize($header);

        return self::metadataTargetForHeader($header) !== null
            || self::isTimestampHeader($normalized)
            || self::isNameHeader($normalized)
            || self::isEmailHeader($normalized);
    }

    public static function suggestedChoiceIndex(string $value, array $options): ?int
    {
        $normalizedValue = self::normalize($value);
        foreach ($options as $index => $option) {
            if (self::normalize((string) $option) === $normalizedValue) {
                return $index;
            }
        }

        $polarity = match ($normalizedValue) {
            'ya', 'iya', 'yes' => 'affirmative',
            'tidak', 'no' => 'negative',
            default => null,
        };
        if ($polarity === null) {
            return null;
        }

        foreach ($options as $index => $option) {
            $normalizedOption = self::normalize((string) $option);
            $optionPolarity = match ($normalizedOption) {
                'ya', 'iya', 'yes' => 'affirmative',
                'tidak', 'no' => 'negative',
                default => null,
            };
            if ($optionPolarity === $polarity) {
                return $index;
            }
        }

        return null;
    }

    public static function isValidImportedAnswer(string $type, string $value, array $options = [], array $config = []): bool
    {
        $value = trim($value);
        if ($value === '') {
            return false;
        }

        if (in_array($type, ['radio', 'select', 'multiple_grid'], true)) {
            return self::suggestedChoiceIndex($value, $options) !== null;
        }

        if (in_array($type, ['checkbox', 'checkbox_grid'], true)) {
            return self::canonicalChoiceValues($value, $options) !== null;
        }

        if (in_array($type, ['number', 'linear_scale', 'rating'], true)) {
            $numericValue = str_replace(',', '.', $value);
            if (! is_numeric($numericValue)) {
                return false;
            }

            $number = (float) $numericValue;
            if (in_array($type, ['linear_scale', 'rating'], true) && floor($number) !== $number) {
                return false;
            }

            $minimum = match ($type) {
                'linear_scale' => (float) ($config['scale_min'] ?? 1),
                'rating' => 1.0,
                default => null,
            };
            $maximum = match ($type) {
                'linear_scale' => (float) ($config['scale_max'] ?? 5),
                'rating' => (float) ($config['rating_max'] ?? 5),
                default => null,
            };

            return ($minimum === null || $number >= $minimum)
                && ($maximum === null || $number <= $maximum);
        }

        if ($type === 'date') {
            return self::parseDate($value) !== null;
        }

        if ($type === 'time') {
            if (preg_match('/^(\d{1,2}):([0-5]\d)(?::([0-5]\d))?$/', $value, $matches) !== 1) {
                return false;
            }

            return (int) $matches[1] <= 23;
        }

        return true;
    }

    public static function normalizeImportedAnswer(string $type, string $value, array $options = []): ?string
    {
        if (in_array($type, ['radio', 'select', 'multiple_grid'], true)) {
            $optionIndex = self::suggestedChoiceIndex($value, $options);

            return $optionIndex === null ? null : (string) $options[$optionIndex];
        }

        if (in_array($type, ['checkbox', 'checkbox_grid'], true)) {
            $canonicalValues = self::canonicalChoiceValues($value, $options);

            return $canonicalValues === null ? null : implode(', ', $canonicalValues);
        }

        return trim($value);
    }

    private static function canonicalChoiceValues(string $value, array $options): ?array
    {
        $parts = array_values(array_filter(
            array_map('trim', preg_split('/\s*(?:,|;|\n)\s*/', $value) ?: []),
            static fn (string $part): bool => $part !== '',
        ));
        if ($parts === []) {
            return null;
        }

        $canonicalValues = [];
        foreach ($parts as $part) {
            $optionIndex = self::suggestedChoiceIndex($part, $options);
            if ($optionIndex === null) {
                return null;
            }

            $canonicalValues[] = (string) $options[$optionIndex];
        }

        return array_values(array_unique($canonicalValues));
    }

    private static function metadataTargetForHeader(string $header): ?string
    {
        $normalized = self::normalize($header);

        if ($normalized === 'pelaksana uji kompetensi') {
            return 'metadata:pelaksana';
        }
        if ($normalized === 'tanggal pelaksanaan uji') {
            return 'metadata:assessment_date';
        }
        if ($normalized === 'lokasi pelaksanaan uji') {
            return 'metadata:location';
        }
        if ($normalized === 'pengajar fasilitator pelatihan' || $normalized === 'pengajar fasilitator' || $normalized === 'fasilitator pelatihan') {
            return 'metadata:facilitator';
        }

        return null;
    }

    public static function buildMapping(array $headers, ?SurveyFormVersion $version): array
    {
        $questions = $version?->sections()->with('questions')->get()->flatMap->questions->where('is_active', true)->values() ?? collect();

        return array_map(function (string $header) use ($questions): array {
            $normalized = self::normalize($header);
            $target = 'ignore';
            if (self::isTimestampHeader($normalized)) {
                $target = 'timestamp';
            } elseif (self::isNameHeader($normalized)) {
                $target = 'respondent_name';
            } elseif (self::isEmailHeader($normalized)) {
                $target = 'respondent_email';
            } elseif (self::metadataTargetForHeader($header) !== null) {
                $target = self::metadataTargetForHeader($header);
            } else {
                $best = $questions->first(fn (SurveyQuestion $q) => self::normalize($q->label) === $normalized);
                if ($best) {
                    $target = 'question:'.$best->id;
                }
            }

            return ['source' => $header, 'target' => $target];
        }, $headers);
    }

    public static function createFormFromResultImport(array $data, ?int $userId = null): SurveyForm
    {
        $questions = [];
        foreach (($data['questions'] ?? []) as $question) {
            if (! ($question['include'] ?? true)) {
                continue;
            }
            $questions[] = [
                'label' => (string) ($question['label'] ?? ''),
                'type' => (string) ($question['type'] ?? 'text'),
                'is_required' => false,
                'config' => $question['config'] ?? [],
                'options' => array_map(fn ($v) => ['label' => (string) $v], $question['options'] ?? []),
            ];
        }

        return SurveyFormImportService::createFormFromImport([
            'name' => $data['name'] ?? 'Form hasil import',
            'assessment_session_id' => $data['assessment_session_id'] ?? null,
            'description' => $data['description'] ?? 'Form dibuat otomatis saat import hasil lama.',
            'audience' => $data['audience'] ?? 'pengawas',
            'section_title' => $data['section_title'] ?? 'Pertanyaan',
            'questions' => $questions,
            'filename' => $data['filename'] ?? null,
        ], $userId);
    }

    public static function queueImport(array $data, int $userId): SurveyImportBatch
    {
        $path = (string) ($data['path'] ?? '');
        $disk = (string) ($data['disk'] ?? 'local');
        $form = $data['form'] ?? null;

        if ($path === '') {
            throw new RuntimeException('File import tidak ditemukan.');
        }
        if (! $form instanceof SurveyForm) {
            throw new RuntimeException('Form tujuan tidak valid.');
        }

        $absolutePath = Storage::disk($disk)->path($path);
        if (! is_file($absolutePath)) {
            throw new RuntimeException('File import tidak ditemukan pada penyimpanan. Unggah ulang file lalu coba lagi.');
        }

        $fingerprint = hash_file('sha256', $absolutePath);
        $sessionId = $data['assessment_session_id'] ?? $form->assessment_session_id;

        // Tolak klik ganda/worker aktif dan pengiriman ulang file identik yang sudah berhasil.
        // Compare file fingerprints across batches, not storage paths. Re-uploading
        // the same workbook creates a new path but must still be recognized as the
        // same import for the same form, session, and respondent type.
        $priorBatches = SurveyImportBatch::query()
            ->where('options->fingerprint', $fingerprint)
            ->latest('id')
            ->limit(100)
            ->get();

        foreach ($priorBatches as $priorBatch) {
            $options = $priorBatch->options ?? [];
            if (($options['fingerprint'] ?? null) !== $fingerprint) {
                continue;
            }
            if ((int) ($options['form_id'] ?? 0) !== (int) $form->id) {
                continue;
            }
            if ((string) ($options['assessment_session_id'] ?? '') !== (string) ($sessionId ?? '')) {
                continue;
            }
            if ((string) ($options['audience'] ?? '') !== (string) ($data['audience'] ?? $form->audience)) {
                continue;
            }

            if (in_array($priorBatch->status, ['queued', 'processing'], true)) {
                if ($priorBatch->updated_at && $priorBatch->updated_at->lt(now()->subMinutes(30))) {
                    $priorBatch->update([
                        'status' => 'failed',
                        'finished_at' => now(),
                        'error_summary' => 'Batch ditandai gagal otomatis karena tidak ada pembaruan progres selama lebih dari 30 menit. Periksa baris yang sudah berhasil sebelum mencoba ulang.',
                    ]);

                    continue;
                }
                throw new RuntimeException('File ini masih sedang diproses pada Batch Import #'.$priorBatch->id.'. Tunggu sampai statusnya selesai sebelum mencoba lagi.');
            }
            if ((int) $priorBatch->success_rows > 0) {
                throw new RuntimeException('File identik sudah pernah menghasilkan '.number_format((int) $priorBatch->success_rows, 0, ',', '.').' baris berhasil pada Batch #'.$priorBatch->id.'. Import ulang diblokir untuk mencegah data ganda. Buka Riwayat Import untuk memeriksa hasil atau baris yang gagal.');
            }
        }

        $totalRows = (int) ($data['total_rows'] ?? 0);
        $batch = SurveyImportBatch::create(['uploaded_by' => $userId,
            'original_filename' => basename((string) ($data['filename'] ?? $path)),
            'disk' => $disk,
            'path' => $path,
            'status' => 'queued',
            'total_rows' => $totalRows,
            'processed_rows' => 0,
            'success_rows' => 0,
            'failed_rows' => 0,
            'options' => [
                'form_id' => $form->id,
                'form_name' => $form->name,
                'fingerprint' => $fingerprint,
                'assessment_session_id' => $sessionId,
                'audience' => $data['audience'] ?? $form->audience,
                'mapping' => $data['mapping'] ?? [],
                'cleaning_rules' => $data['cleaning_rules'] ?? [],
            ],
        ]);

        ImportSurveyResultsJob::dispatch(
            $batch->id,
            $form->id,
            $data['mapping'] ?? [],
            $sessionId,
            $data['audience'] ?? $form->audience,
            $data['cleaning_rules'] ?? [],
        );

        return $batch;
    }

    public static function processBatch(
        SurveyImportBatch $batch,
        SurveyForm $form,
        array $mapping,
        mixed $assessmentSessionId,
        string $audience,
        array $cleaningRules = [],
    ): void {
        $path = $batch->path;
        $disk = $batch->disk;
        $version = $form->versions()->where('status', 'published')->orderByDesc('version')->first()
            ?? $form->versions()->orderByDesc('version')->first();
        if (! $version) {
            throw new RuntimeException('Form tujuan belum memiliki versi pertanyaan.');
        }

        $source = SurveyFormImportService::readData($path, $disk);
        $totalRows = count($source['rows']);
        $batch->update(['total_rows' => $totalRows]);
        $mapping = collect($mapping)->keyBy('source');
        $questions = $version->sections()->with('questions.options')->get()->flatMap->questions
            ->where('is_active', true)->keyBy('id');

        $batch->update(['status' => 'processing', 'started_at' => now()]);
        $success = (int) $batch->success_rows;
        $failed = (int) $batch->failed_rows;

        foreach ($source['rows'] as $index => $row) {
            $rowNumber = $index + 2;
            $importRow = $batch->rows()->firstOrCreate(
                ['row_number' => $rowNumber],
                [
                    'status' => 'processing',
                    'source_data' => self::rowAsAssoc($source['headers'], $row),
                ],
            );

            if ($importRow->status === 'success') {
                unset($source['rows'][$index], $row, $importRow);
                if ((($index + 1) % 25) === 0) {
                    $batch->update(['processed_rows' => $index + 1, 'success_rows' => $success, 'failed_rows' => $failed]);
                }

                continue;
            }

            $importRow->update([
                'status' => 'processing',
                'source_data' => self::rowAsAssoc($source['headers'], $row),
                'error_message' => null,
            ]);

            try {
                $submission = DB::transaction(function () use ($source, $row, $mapping, $version, $assessmentSessionId, $audience, $batch, $questions, $cleaningRules): SurveySubmission {
                    $timestamp = self::mappedValue($source['headers'], $row, $mapping, 'timestamp');
                    $name = self::mappedValue($source['headers'], $row, $mapping, 'respondent_name');
                    $email = self::mappedValue($source['headers'], $row, $mapping, 'respondent_email');
                    $submittedAt = self::parseDateTime($timestamp);
                    $startedAt = $submittedAt?->copy()->subMinute();

                    // Tolak duplikat sebelum membuat submission:
                    // 1) email yang sama pada tanggal yang sama dalam form/sesi yang sama;
                    // 2) timestamp yang sama persis untuk email yang sama.
                    $sessionId = $assessmentSessionId;
                    self::assertNotDuplicate(
                        $version->id,
                        $sessionId,
                        $email,
                        $submittedAt,
                        $source['headers'],
                        $row,
                    );

                    $legacyMetadata = [
                        'source' => 'legacy_import',
                        'import_batch_id' => $batch->id,
                        'import_filename' => $batch->original_filename,
                    ];
                    foreach ($mapping as $sourceHeader => $map) {
                        $target = (string) ($map['target'] ?? 'ignore');
                        if (! Str::startsWith($target, 'metadata:')) {
                            continue;
                        }
                        $metaKey = Str::after($target, 'metadata:');
                        $metaValue = self::valueForHeader($source['headers'], $row, $sourceHeader);
                        if ($metaValue !== '') {
                            $legacyMetadata[$metaKey] = $metaValue;
                        }
                    }

                    $submission = SurveySubmission::create([
                        'survey_form_version_id' => $version->id,
                        'assessment_session_id' => $assessmentSessionId,
                        'respondent_type' => $audience,
                        'respondent_name' => $name !== '' ? $name : null,
                        'respondent_email' => $email !== '' ? $email : null,
                        'status' => 'submitted',
                        'completion_percentage' => 100,
                        'started_at' => $startedAt,
                        'submitted_at' => $submittedAt ?? now(),
                        'metadata' => $legacyMetadata,
                    ]);

                    foreach ($mapping as $sourceHeader => $map) {
                        $target = (string) ($map['target'] ?? 'ignore');
                        if (! Str::startsWith($target, 'question:')) {
                            continue;
                        }
                        $question = $questions->get((int) Str::after($target, 'question:'));
                        if (! $question) {
                            continue;
                        }
                        $value = self::valueForHeader($source['headers'], $row, $sourceHeader);
                        $value = self::cleanImportedValue($sourceHeader, $value, $cleaningRules);
                        if ($value === null) {
                            continue;
                        }
                        self::storeAnswer($submission, $question, $value);
                    }

                    return $submission;
                });

                $importRow->update(['status' => 'success', 'survey_submission_id' => $submission->id, 'normalized_data' => ['submission_id' => $submission->id]]);
                $success++;
            } catch (Throwable $e) {
                $importRow->update(['status' => 'failed', 'error_message' => Str::limit($e->getMessage(), 2000)]);
                $failed++;
            }

            if ((($index + 1) % 25) === 0 || ($index + 1) === count($source['rows'])) {
                $batch->update([
                    'processed_rows' => $index + 1,
                    'success_rows' => $success,
                    'failed_rows' => $failed,
                ]);
            }
        }

        $batch->update([
            'status' => $failed > 0 ? ($success > 0 ? 'completed_with_errors' : 'failed') : 'completed',
            'processed_rows' => $totalRows,
            'success_rows' => $success,
            'failed_rows' => $failed,
            'finished_at' => now(),
            'error_summary' => $failed > 0 ? "{$failed} baris gagal diimport. Periksa detail batch." : null,
        ]);
    }

    public static function import(array $data, int $userId): SurveyImportBatch
    {
        $path = (string) ($data['path'] ?? '');
        $disk = (string) ($data['disk'] ?? 'local');
        if ($path === '') {
            throw new RuntimeException('File import tidak ditemukan.');
        }

        $form = $data['form'];
        if (! $form instanceof SurveyForm) {
            throw new RuntimeException('Form tujuan tidak valid.');
        }
        $version = $form->versions()->where('status', 'published')->orderByDesc('version')->first()
            ?? $form->versions()->orderByDesc('version')->first();
        if (! $version) {
            throw new RuntimeException('Form tujuan belum memiliki versi pertanyaan.');
        }

        $source = SurveyFormImportService::readData($path, $disk);
        $mapping = collect($data['mapping'] ?? [])->keyBy('source');
        $batch = SurveyImportBatch::create([
            'uploaded_by' => $userId,
            'original_filename' => basename((string) ($data['filename'] ?? $path)),
            'disk' => $disk,
            'path' => $path,
            'status' => 'processing',
            'total_rows' => count($source['rows']),
            'started_at' => now(),
        ]);

        $batch->update(['status' => 'processing']);
        $success = 0;
        $failed = 0;

        foreach ($source['rows'] as $index => $row) {
            $rowNumber = $index + 2;
            $importRow = $batch->rows()->create([
                'row_number' => $rowNumber,
                'status' => 'processing',
                'source_data' => self::rowAsAssoc($source['headers'], $row),
            ]);

            try {
                $submission = DB::transaction(function () use ($source, $row, $mapping, $version, $data): SurveySubmission {
                    $timestamp = self::mappedValue($source['headers'], $row, $mapping, 'timestamp');
                    $name = self::mappedValue($source['headers'], $row, $mapping, 'respondent_name');
                    $email = self::mappedValue($source['headers'], $row, $mapping, 'respondent_email');
                    $submittedAt = self::parseDateTime($timestamp);
                    $startedAt = $submittedAt?->copy()->subMinute();

                    $sessionId = $data['assessment_session_id'] ?? $version->form->assessment_session_id;
                    self::assertNotDuplicate(
                        $version->id,
                        $sessionId,
                        $email,
                        $submittedAt,
                        $source['headers'],
                        $row,
                    );

                    $legacyMetadata = [
                        'source' => 'legacy_import',
                        'import_filename' => basename((string) ($data['filename'] ?? '')),
                    ];
                    foreach ($mapping as $sourceHeader => $map) {
                        $target = (string) ($map['target'] ?? 'ignore');
                        if (! Str::startsWith($target, 'metadata:')) {
                            continue;
                        }
                        $metaKey = Str::after($target, 'metadata:');
                        $metaValue = self::valueForHeader($source['headers'], $row, $sourceHeader);
                        if ($metaValue !== '') {
                            $legacyMetadata[$metaKey] = $metaValue;
                        }
                    }

                    $submission = SurveySubmission::create([
                        'survey_form_version_id' => $version->id,
                        'assessment_session_id' => $data['assessment_session_id'] ?? $version->form->assessment_session_id,
                        'respondent_type' => $data['audience'] ?? $version->form->audience,
                        'respondent_name' => $name !== '' ? $name : null,
                        'respondent_email' => $email !== '' ? $email : null,
                        'status' => 'submitted',
                        'completion_percentage' => 100,
                        'started_at' => $startedAt,
                        'submitted_at' => $submittedAt ?? now(),
                        'metadata' => $legacyMetadata,
                    ]);

                    $questions = $version->sections()->with('questions.options')->get()->flatMap->questions->where('is_active', true)->keyBy('id');
                    foreach ($mapping as $sourceHeader => $map) {
                        $target = (string) ($map['target'] ?? 'ignore');
                        if (! Str::startsWith($target, 'question:')) {
                            continue;
                        }
                        $question = $questions->get((int) Str::after($target, 'question:'));
                        if (! $question) {
                            continue;
                        }
                        $value = self::valueForHeader($source['headers'], $row, $sourceHeader);
                        if ($value === '') {
                            continue;
                        }
                        self::storeAnswer($submission, $question, $value);
                    }

                    return $submission;
                });

                $importRow->update(['status' => 'success', 'survey_submission_id' => $submission->id, 'normalized_data' => ['submission_id' => $submission->id]]);
                $success++;
            } catch (Throwable $e) {
                $importRow->update(['status' => 'failed', 'error_message' => Str::limit($e->getMessage(), 2000)]);
                $failed++;
            }

            if (($index + 1) % 50 === 0) {
                $batch->update(['processed_rows' => $index + 1, 'success_rows' => $success, 'failed_rows' => $failed]);
            }
        }

        $batch->update([
            'status' => $failed > 0 ? ($success > 0 ? 'completed_with_errors' : 'failed') : 'completed',
            'processed_rows' => count($source['rows']),
            'success_rows' => $success,
            'failed_rows' => $failed,
            'finished_at' => now(),
            'error_summary' => $failed > 0 ? "{$failed} baris gagal diimport. Periksa detail batch." : null,
        ]);

        return $batch;
    }

    /**
     * Mencegah import membuat submission duplikat.
     * Pemeriksaan dibatasi pada versi form dan sesi yang sama agar email yang
     * sama pada kegiatan/sesi berbeda tetap dapat tercatat.
     *
     * Jika email kosong, pemeriksaan email tidak dilakukan karena tidak ada
     * identitas stabil yang aman untuk dibandingkan.
     */
    private static function assertNotDuplicate(
        int $formVersionId,
        mixed $assessmentSessionId,
        string $email,
        ?Carbon $submittedAt,
        array $headers,
        array $row,
    ): void {
        $email = Str::lower(trim($email));

        if ($email === '' || ! $submittedAt) {
            return;
        }

        $query = SurveySubmission::query()
            ->where('survey_form_version_id', $formVersionId)
            ->where('respondent_email', '!=', '')
            ->whereRaw('LOWER(TRIM(respondent_email)) = ?', [$email]);

        if ($assessmentSessionId === null) {
            $query->whereNull('assessment_session_id');
        } else {
            $query->where('assessment_session_id', $assessmentSessionId);
        }

        $sameTimestamp = (clone $query)
            ->where('submitted_at', $submittedAt->format('Y-m-d H:i:s'))
            ->exists();

        $sameEmailSameDate = (clone $query)
            ->whereDate('submitted_at', $submittedAt->toDateString())
            ->exists();

        if (! $sameTimestamp && ! $sameEmailSameDate) {
            return;
        }

        $emailColumn = self::mappedHeaderForTarget($headers, 'respondent_email');
        $timestampColumn = self::mappedHeaderForTarget($headers, 'timestamp');

        $matchedColumns = array_values(array_filter([
            $emailColumn,
            $timestampColumn,
        ]));

        $columnText = $matchedColumns !== []
            ? implode(' dan ', array_map(fn (string $column): string => '"'.$column.'"', $matchedColumns))
            : 'kolom email/timestamp';

        $reason = $sameTimestamp
            ? 'email dan timestamp sama persis dengan data yang sudah tersimpan'
            : 'email yang sama sudah memiliki submission pada tanggal '.$submittedAt->format('d-m-Y');

        throw new RuntimeException(
            'Duplikat terdeteksi pada '.$columnText.': '.$reason.'. Baris ini dilewati agar tidak membuat data ganda.'
        );
    }

    private static function mappedHeaderForTarget(array $headers, string $target): ?string
    {
        // Nama kolom dikenali dari header standar; tetap informatif meskipun
        // mapping disimpan dengan format source/target di halaman import.
        foreach ($headers as $header) {
            $normalized = self::normalize((string) $header);
            if ($target === 'respondent_email' && self::isEmailHeader($normalized)) {
                return (string) $header;
            }
            if ($target === 'timestamp' && self::isTimestampHeader($normalized)) {
                return (string) $header;
            }
        }

        return null;
    }

    private static function storeAnswer(SurveySubmission $submission, SurveyQuestion $question, string $value): void
    {
        $singleChoiceOption = null;
        $answer = [
            'survey_submission_id' => $submission->id,
            'survey_question_id' => $question->id,
            'value_text' => null,
            'value_number' => null,
            'value_boolean' => null,
            'value_date' => null,
            'value_datetime' => null,
            'value_json' => null,
        ];

        if (in_array($question->type, ['radio', 'select'], true)) {
            $optionIndex = self::suggestedChoiceIndex($value, $question->options->pluck('label')->all());
            $singleChoiceOption = $optionIndex === null ? null : $question->options->values()->get($optionIndex);
            if (! $singleChoiceOption) {
                throw new RuntimeException('Jawaban "'.Str::limit($value, 80).'" tidak termasuk pilihan untuk pertanyaan "'.Str::limit($question->label, 100).'". Bersihkan nilai pada tahap Pembersihan data atau sesuaikan pilihan jawaban.');
            }
            $answer['value_text'] = $singleChoiceOption->label;
        } elseif (in_array($question->type, ['checkbox', 'checkbox_grid'], true)) {
            $choiceOptions = $question->type === 'checkbox'
                ? $question->options->pluck('label')->all()
                : collect($question->config['grid_columns'] ?? [])->pluck('label')->all();
            $normalizedValue = self::normalizeImportedAnswer($question->type, $value, $choiceOptions);
            if ($normalizedValue === null) {
                throw new RuntimeException('Terdapat jawaban yang bukan pilihan tersedia untuk pertanyaan "'.Str::limit($question->label, 100).'". Bersihkan nilai pada tahap Pembersihan data.');
            }
            $parts = array_values(array_filter(array_map('trim', preg_split('/\s*(?:,|;|\n)\s*/', $normalizedValue) ?: [])));
            $answer['value_json'] = $parts;
            $answer['value_text'] = implode(', ', $parts);
        } elseif ($question->type === 'multiple_grid') {
            $options = collect($question->config['grid_columns'] ?? [])->pluck('label')->all();
            $normalizedValue = self::normalizeImportedAnswer($question->type, $value, $options);
            if ($normalizedValue === null) {
                throw new RuntimeException('Jawaban "'.Str::limit($value, 80).'" tidak termasuk pilihan kisi untuk pertanyaan "'.Str::limit($question->label, 100).'". Bersihkan nilai pada tahap Pembersihan data.');
            }
            $answer['value_text'] = $normalizedValue;
        } elseif ($question->type === 'number' || $question->type === 'linear_scale' || $question->type === 'rating') {
            $numericValue = str_replace(',', '.', $value);
            if (! is_numeric($numericValue)) {
                throw new RuntimeException('Jawaban "'.Str::limit($value, 80).'" bukan angka untuk pertanyaan "'.Str::limit($question->label, 100).'".');
            }
            $answer['value_number'] = (float) $numericValue;
        } elseif ($question->type === 'date') {
            $date = self::parseDate($value);
            if (! $date) {
                throw new RuntimeException('Jawaban "'.Str::limit($value, 80).'" bukan tanggal yang valid untuk pertanyaan "'.Str::limit($question->label, 100).'".');
            }
            $answer['value_date'] = $date->format('Y-m-d');
        } elseif ($question->type === 'time') {
            $answer['value_text'] = $value;
        } else {
            $answer['value_text'] = $value;
        }

        $answerModel = $submission->answers()->create($answer);
        if ($singleChoiceOption) {
            $answerModel->options()->sync([$singleChoiceOption->id]);
        } elseif ($question->type === 'checkbox') {
            $parts = array_map(fn ($v) => self::normalize($v), $answer['value_json'] ?? []);
            $optionIds = $question->options->filter(fn ($option) => in_array(self::normalize($option->label), $parts, true))->pluck('id')->all();
            $answerModel->options()->sync($optionIds);
        }
    }

    public static function cleanImportedValue(string $source, string $value, array $cleaningRules): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        $sourceRules = $cleaningRules[$source] ?? [];
        if (! is_array($sourceRules) || ! array_key_exists($value, $sourceRules)) {
            return $value;
        }

        $cleanedValue = $sourceRules[$value];
        if (! is_string($cleanedValue) || trim($cleanedValue) === '') {
            return null;
        }

        return trim($cleanedValue);
    }

    private static function rowAsAssoc(array $headers, array $row): array
    {
        $out = [];
        foreach ($headers as $i => $header) {
            $out[$header] = $row[$i] ?? '';
        }

        return $out;
    }

    private static function mappedValue(array $headers, array $row, $mapping, string $target): string
    {
        foreach ($mapping as $source => $map) {
            if (($map['target'] ?? null) === $target) {
                return self::valueForHeader($headers, $row, $source);
            }
        }

        return '';
    }

    private static function valueForHeader(array $headers, array $row, string $header): string
    {
        $index = array_search($header, $headers, true);

        return $index === false ? '' : trim((string) ($row[$index] ?? ''));
    }

    private static function parseDateTime(string $value): ?Carbon
    {
        if ($value === '') {
            return null;
        }
        if (is_numeric($value) && (float) $value > 20000) {
            return Carbon::create(1899, 12, 30)->addDays((int) floor((float) $value))->addSeconds((int) round(((float) $value - floor((float) $value)) * 86400));
        }
        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }

    private static function parseDate(string $value): ?Carbon
    {
        try {
            return Carbon::parse($value);
        } catch (Throwable) {
            return null;
        }
    }

    private static function normalize(string $value): string
    {
        $value = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return Str::of($value)->lower()->replaceMatches('/[^a-z0-9]+/u', ' ')->squish()->value();
    }

    private static function isTimestampHeader(string $value): bool
    {
        return str_contains($value, 'timestamp') || str_contains($value, 'stempel waktu') || str_contains($value, 'waktu pengisian') || $value === 'waktu';
    }

    private static function isNameHeader(string $value): bool
    {
        return in_array($value, ['nama', 'nama lengkap', 'nama pengawas', 'nama responden', 'pengawas ujian'], true);
    }

    private static function isEmailHeader(string $value): bool
    {
        return in_array($value, ['email', 'email address', 'alamat email', 'alamat e mail', 'alamat surel', 'surel', 'e mail'], true)
            || str_starts_with($value, 'email address ');
    }
}
