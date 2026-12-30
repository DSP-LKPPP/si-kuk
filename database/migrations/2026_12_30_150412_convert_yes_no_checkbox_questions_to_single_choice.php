<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Pertanyaan Iya/Tidak dengan "Catatan" dulu berupa kotak centang, sehingga Iya dan Tidak bisa dipilih bersamaan.
 * Jenisnya menjadi pilihan ganda dan catatannya hanya muncul untuk jawaban yang tidak diharapkan.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('survey_questions')->where('type', 'checkbox')->orderBy('id')->each(function (object $question): void {
            $config = json_decode((string) $question->config, true) ?: [];
            $options = DB::table('survey_options')->where('survey_question_id', $question->id)->orderBy('sort_order')->pluck('label', 'id')->all();
            $no = array_search('Tidak', $options, true);
            $yes = array_key_first(array_diff_key($options, [$no => true]));

            if (($config['other_label'] ?? null) !== 'Catatan' || count($options) !== 2 || $no === false || ! in_array($options[$yes], ['Iya', 'Ya'], true)) {
                return;
            }

            $help = trim(strip_tags((string) $question->help_text));
            $isNoteForYes = preg_match('/pilihan "(iya|ya)"/iu', $help) === 1
                || ($help === '' && ($config['cluster_expected'] ?? null) === 'tidak');

            unset($config['allow_other'], $config['other_label'], $config['other_placeholder']);
            $config['note_when'] = $isNoteForYes ? $options[$yes] : 'Tidak';

            DB::table('survey_questions')->where('id', $question->id)->update([
                'type' => 'radio',
                // Petunjuk bawaannya digantikan oleh catatan yang muncul sendiri; petunjuk buatan admin dipertahankan.
                'help_text' => preg_match('/^Apabila pilihan "(iya|ya|tidak)" mohon dapat menambahkan catatan$/iu', $help) === 1 ? null : $question->help_text,
                'config' => json_encode($config, JSON_UNESCAPED_UNICODE),
            ]);

            $this->separateNotes((int) $question->id, $options);
        });
    }

    public function down(): void
    {
        DB::table('survey_questions')->where('type', 'radio')->whereNotNull('config->note_when')->orderBy('id')->each(function (object $question): void {
            $config = json_decode((string) $question->config, true) ?: [];
            $noteWhen = mb_strtolower((string) $config['note_when']);
            unset($config['note_when'], $config['note_required'], $config['note_placeholder']);

            DB::table('survey_questions')->where('id', $question->id)->update([
                'type' => 'checkbox',
                'help_text' => $question->help_text ?? "Apabila pilihan \"{$noteWhen}\" mohon dapat menambahkan catatan",
                'config' => json_encode([...$config, 'allow_other' => true, 'other_label' => 'Catatan', 'other_placeholder' => 'Tuliskan catatan…'], JSON_UNESCAPED_UNICODE),
            ]);
            DB::table('survey_answers')->where('survey_question_id', $question->id)->orderBy('id')->each(function (object $answer): void {
                $stored = json_decode((string) $answer->value_json, true) ?: [];
                if (! array_is_list($stored) || $stored === []) {
                    $values = array_values(array_filter([$answer->value_text, $stored['note'] ?? null], filled(...)));
                    DB::table('survey_answers')->where('id', $answer->id)->update(['value_text' => implode(', ', $values), 'value_json' => json_encode($values, JSON_UNESCAPED_UNICODE)]);
                }
            });
        });
    }

    /**
     * Jawaban yang memilih keduanya atau hanya berisi catatan dibiarkan apa adanya karena maksudnya tidak bisa dipastikan.
     *
     * @param  array<int, string>  $options
     */
    private function separateNotes(int $questionId, array $options): void
    {
        DB::table('survey_answers')->where('survey_question_id', $questionId)->orderBy('id')->each(function (object $answer) use ($options): void {
            $values = array_map(strval(...), array_filter(json_decode((string) $answer->value_json, true) ?: [], is_scalar(...)));
            $chosen = array_values(array_intersect($values, $options));
            if (count($chosen) !== 1) {
                return;
            }

            $note = implode(', ', array_diff($values, $options));
            DB::table('survey_answers')->where('id', $answer->id)->update([
                'value_text' => $chosen[0],
                'value_json' => $note !== '' ? json_encode(['note' => $note], JSON_UNESCAPED_UNICODE) : null,
            ]);
        });
    }
};
