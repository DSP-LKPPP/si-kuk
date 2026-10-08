<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SurveyForm;
use App\Models\SurveyFormVersion;
use App\Models\SurveyImportBatch;
use App\Models\SurveyImportRow;
use App\Models\SurveyQuestion;
use App\Models\SurveySubmission;
use App\Jobs\ImportSurveyResultsJob;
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
        foreach ($data['headers'] as $index => $header) {
            $values = array_values(array_filter(array_map(fn ($row) => $row[$index] ?? '', $data['rows']), fn ($v) => $v !== ''));
            $questions[] = SurveyFormImportService::inferForResult($header, $values);
        }

        return $data + ['questions' => $questions, 'sample_rows' => array_slice($data['rows'], 0, 12)];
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
            } else {
                $best = $questions->first(fn (SurveyQuestion $q) => self::normalize($q->label) === $normalized);
                if ($best) {
                    $target = 'question:' . $best->id;
                }
            }
            return ['source' => $header, 'target' => $target];
        }, $headers);
    }

    public static function createFormFromResultImport(array $data, ?int $userId = null): SurveyForm
    {
        $questions = [];
        foreach (($data['questions'] ?? []) as $question) {
            if (! ($question['include'] ?? true)) continue;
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
            'assessment_type_id' => $data['assessment_type_id'] ?? null,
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

        $totalRows = (int) ($data['total_rows'] ?? 0);
        $batch = SurveyImportBatch::create([            'uploaded_by' => $userId,
            'original_filename' => basename((string) ($data['filename'] ?? $path)),
            'disk' => $disk,
            'path' => $path,
            'status' => 'queued',
            'total_rows' => $totalRows,
            'processed_rows' => 0,
            'success_rows' => 0,
            'failed_rows' => 0,
        ]);

        ImportSurveyResultsJob::dispatch(
            $batch->id,
            $form->id,
            $data['mapping'] ?? [],
            $data['assessment_session_id'] ?? $form->assessment_session_id,
            $data['audience'] ?? $form->audience,
        );

        return $batch;
    }

    public static function processBatch(
        SurveyImportBatch $batch,
        SurveyForm $form,
        array $mapping,
        mixed $assessmentSessionId,
        string $audience,
    ): void
    {
        $path = $batch->path;
        $disk = $batch->disk;
        $version = $form->versions()->where('status', 'published')->orderByDesc('version')->first()
            ?? $form->versions()->orderByDesc('version')->first();
        if (! $version) {
            throw new RuntimeException('Form tujuan belum memiliki versi pertanyaan.');
        }

        $source = self::readData($path, $disk);
        $batch->update(['total_rows' => count($source['rows'])]);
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
                continue;
            }

            $importRow->update([
                'status' => 'processing',
                'source_data' => self::rowAsAssoc($source['headers'], $row),
                'error_message' => null,
            ]);

            try {
                $submission = DB::transaction(function () use ($source, $row, $mapping, $version, $assessmentSessionId, $audience, $batch, $questions): SurveySubmission {
                    $timestamp = self::mappedValue($source['headers'], $row, $mapping, 'timestamp');
                    $name = self::mappedValue($source['headers'], $row, $mapping, 'respondent_name');
                    $email = self::mappedValue($source['headers'], $row, $mapping, 'respondent_email');
                    $submittedAt = self::parseDateTime($timestamp);
                    $startedAt = $submittedAt?->copy()->subMinute();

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
                        'metadata' => [
                            'source' => 'legacy_import',
                            'import_batch_id' => $batch->id,
                            'import_filename' => $batch->original_filename,
                        ],
                    ]);

                    foreach ($mapping as $sourceHeader => $map) {
                        $target = (string) ($map['target'] ?? 'ignore');
                        if (! Str::startsWith($target, 'question:')) continue;
                        $question = $questions->get((int) Str::after($target, 'question:'));
                        if (! $question) continue;
                        $value = self::valueForHeader($source['headers'], $row, $sourceHeader);
                        if ($value === '') continue;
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

            $batch->update([
                'processed_rows' => $index + 1,
                'success_rows' => $success,
                'failed_rows' => $failed,
            ]);
        }

        $batch->update([
            'status' => $failed > 0 ? ($success > 0 ? 'completed_with_errors' : 'failed') : 'completed',
            'processed_rows' => count($source['rows']),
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
        if ($path === '') throw new RuntimeException('File import tidak ditemukan.');

        $form = $data['form'];
        if (! $form instanceof SurveyForm) throw new RuntimeException('Form tujuan tidak valid.');
        $version = $form->versions()->where('status', 'published')->orderByDesc('version')->first()
            ?? $form->versions()->orderByDesc('version')->first();
        if (! $version) throw new RuntimeException('Form tujuan belum memiliki versi pertanyaan.');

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
                        'metadata' => [
                            'source' => 'legacy_import',
                            'import_filename' => basename((string) ($data['filename'] ?? '')), 
                        ],
                    ]);

                    $questions = $version->sections()->with('questions.options')->get()->flatMap->questions->where('is_active', true)->keyBy('id');
                    foreach ($mapping as $sourceHeader => $map) {
                        $target = (string) ($map['target'] ?? 'ignore');
                        if (! Str::startsWith($target, 'question:')) continue;
                        $question = $questions->get((int) Str::after($target, 'question:'));
                        if (! $question) continue;
                        $value = self::valueForHeader($source['headers'], $row, $sourceHeader);
                        if ($value === '') continue;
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

    private static function storeAnswer(SurveySubmission $submission, SurveyQuestion $question, string $value): void
    {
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

        if (in_array($question->type, ['checkbox', 'checkbox_grid'], true)) {
            $parts = array_values(array_filter(array_map('trim', preg_split('/\s*(?:,|;|\n)\s*/', $value) ?: [])));
            $answer['value_json'] = $parts;
            $answer['value_text'] = implode(', ', $parts);
        } elseif ($question->type === 'number' || $question->type === 'linear_scale' || $question->type === 'rating') {
            $answer['value_number'] = is_numeric($value) ? (float) $value : null;
            $answer['value_text'] = $answer['value_number'] === null ? $value : null;
        } elseif ($question->type === 'date') {
            $date = self::parseDate($value);
            $answer['value_date'] = $date?->format('Y-m-d');
            $answer['value_text'] = $date ? null : $value;
        } elseif ($question->type === 'time') {
            $answer['value_text'] = $value;
        } else {
            $answer['value_text'] = $value;
        }

        $answerModel = $submission->answers()->create($answer);
        if (in_array($question->type, ['radio', 'select'], true)) {
            $normalized = self::normalize($value);
            $optionIds = $question->options->filter(fn ($option) => self::normalize($option->label) === $normalized)->pluck('id')->all();
            if ($optionIds) $answerModel->options()->sync($optionIds);
        } elseif ($question->type === 'checkbox') {
            $parts = array_map(fn ($v) => self::normalize($v), $answer['value_json'] ?? []);
            $optionIds = $question->options->filter(fn ($option) => in_array(self::normalize($option->label), $parts, true))->pluck('id')->all();
            if ($optionIds) $answerModel->options()->sync($optionIds);
        }
    }

    private static function rowAsAssoc(array $headers, array $row): array
    {
        $out = [];
        foreach ($headers as $i => $header) $out[$header] = $row[$i] ?? '';
        return $out;
    }

    private static function mappedValue(array $headers, array $row, $mapping, string $target): string
    {
        foreach ($mapping as $source => $map) if (($map['target'] ?? null) === $target) return self::valueForHeader($headers, $row, $source);
        return '';
    }

    private static function valueForHeader(array $headers, array $row, string $header): string
    {
        $index = array_search($header, $headers, true);
        return $index === false ? '' : trim((string) ($row[$index] ?? ''));
    }

    private static function parseDateTime(string $value): ?Carbon
    {
        if ($value === '') return null;
        if (is_numeric($value) && (float) $value > 20000) return Carbon::create(1899, 12, 30)->addDays((int) floor((float) $value))->addSeconds((int) round(((float) $value - floor((float) $value)) * 86400));
        try { return Carbon::parse($value); } catch (Throwable) { return null; }
    }

    private static function parseDate(string $value): ?Carbon
    {
        try { return Carbon::parse($value); } catch (Throwable) { return null; }
    }

    private static function normalize(string $value): string
    {
        return Str::of($value)->lower()->replaceMatches('/[^a-z0-9]+/u', ' ')->squish()->value();
    }

    private static function isTimestampHeader(string $value): bool
    {
        return str_contains($value, 'timestamp') || str_contains($value, 'stempel waktu') || str_contains($value, 'waktu pengisian') || $value === 'waktu';
    }

    private static function isNameHeader(string $value): bool
    {
        return in_array($value, ['nama', 'nama lengkap', 'nama pengawas', 'nama responden'], true);
    }

    private static function isEmailHeader(string $value): bool
    {
        return str_contains($value, 'email') || str_contains($value, 'alamat surel');
    }
}
