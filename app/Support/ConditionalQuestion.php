<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\SurveyQuestion;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Pertanyaan bersyarat (setara percabangan "buka bagian berdasarkan jawaban" di Google Form):
 * pertanyaan hanya tampil dan divalidasi bila pertanyaan pilihan lain dijawab dengan jawaban tertentu.
 *
 * Syarat disimpan pada config pertanyaan. Syarat yang pertanyaan atau pilihan acuannya sudah tidak ada
 * diabaikan sehingga pertanyaannya tetap tampil.
 */
final class ConditionalQuestion
{
    /** Kode pertanyaan acuan (kode tetap sama pada tiap versi template). */
    public const CONFIG_QUESTION = 'show_if_question';

    /** Label pilihan pada pertanyaan acuan yang membuat pertanyaan ini tampil. */
    public const CONFIG_ANSWER = 'show_if_answer';

    private const SOURCE_TYPES = ['radio', 'select'];

    /**
     * Syarat yang berlaku, dengan kunci ID pertanyaan bersyarat.
     *
     * @param  Collection<int, SurveyQuestion>  $questions  pertanyaan aktif satu versi template
     * @return array<int, array{question_id: int, option_id: int, option_label: string}>
     */
    public static function conditions(Collection $questions): array
    {
        $conditions = [];

        foreach ($questions as $question) {
            $config = (array) ($question->config ?? []);
            $sourceCode = trim((string) ($config[self::CONFIG_QUESTION] ?? ''));
            $answerLabel = Str::lower(trim((string) ($config[self::CONFIG_ANSWER] ?? '')));
            if ($sourceCode === '' || $answerLabel === '') {
                continue;
            }

            $source = $questions->first(static fn (SurveyQuestion $candidate): bool => $candidate->code === $sourceCode
                && $candidate->id !== $question->id
                && in_array($candidate->type, self::SOURCE_TYPES, true));
            $option = $source?->options->first(static fn ($option): bool => $option->is_active && Str::lower(trim((string) $option->label)) === $answerLabel);
            if ($option === null) {
                continue;
            }

            $conditions[(int) $question->id] = [
                'question_id' => (int) $source->id,
                'option_id' => (int) $option->id,
                'option_label' => (string) $option->label,
            ];
        }

        return $conditions;
    }

    /**
     * Pertanyaan yang tampil untuk jawaban yang dikirim responden.
     *
     * @param  Collection<int, SurveyQuestion>  $questions
     * @param  array<int|string, mixed>  $answers  ID pertanyaan => jawaban
     * @return Collection<int, SurveyQuestion>
     */
    public static function visible(Collection $questions, array $answers): Collection
    {
        $conditions = self::conditions($questions);

        return $questions->reject(static function (SurveyQuestion $question) use ($conditions, $answers): bool {
            $condition = $conditions[(int) $question->id] ?? null;
            if ($condition === null) {
                return false;
            }

            $answer = $answers[$condition['question_id']] ?? null;
            $answer = is_scalar($answer) ? trim((string) $answer) : '';

            return $answer !== (string) $condition['option_id']
                && Str::lower($answer) !== Str::lower(trim($condition['option_label']));
        })->values();
    }
}
