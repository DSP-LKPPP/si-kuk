<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SurveyCluster;
use App\Support\NonLevelOneClusterCatalog;
use App\Support\NonLevelOneForms;
use App\Support\RespondentType;
use Illuminate\Support\Str;
use InvalidArgumentException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Menulis template impor pertanyaan (.xlsx) kuesioner Non Level 1: sheet pertama berisi judul kolom
 * seperti ekspor respons Google Form, sheet "Struktur Form" menjelaskan jenis, pilihan, bagian, dan
 * kluster tiap kolom sehingga dapat langsung dipakai di menu Import Template Kuesioner.
 */
final class NonLevelOneTemplateWriter
{
    /** @var list<string> */
    public const STRUCTURE_COLUMNS = [
        'Kolom', 'Bagian', 'Keterangan Bagian', 'Jenis', 'Wajib', 'Pilihan', 'Opsi Lainnya', 'Placeholder',
        'Skala Min', 'Skala Maks', 'Label Min', 'Label Maks', 'Deskripsi', 'Kluster', 'No. Butir', 'Cara Hitung', 'Jawaban Diharapkan',
    ];

    /** @var array<string, string> */
    private const TYPE_NAMES = [
        'text' => 'Jawaban singkat', 'textarea' => 'Paragraf', 'radio' => 'Pilihan ganda', 'checkbox' => 'Kotak centang',
        'select' => 'Drop-down', 'linear_scale' => 'Skala linier', 'date' => 'Tanggal', 'time' => 'Waktu',
    ];

    /** @var array<string, string> */
    private const SCORING_NAMES = [
        SurveyCluster::SCORING_SCALE => 'Skala',
        SurveyCluster::SCORING_YES_NO => 'Ya/Tidak',
        SurveyCluster::SCORING_INFO => 'Informasi',
    ];

    public static function fileName(string $audience): string
    {
        return 'Template Import Kuesioner Non Level 1 - '.RespondentType::label($audience).'.xlsx';
    }

    public function write(string $audience, string $absolutePath): void
    {
        $definition = NonLevelOneForms::definitions()[$audience] ?? throw new InvalidArgumentException("Kuesioner Non Level 1 untuk responden \"{$audience}\" tidak tersedia.");

        $headers = ['Timestamp', 'Email Address'];
        $structure = [
            $this->structureRow('Timestamp', '-', '', 'Otomatis Google Form', false),
            $this->structureRow('Email Address', '-', '', 'Otomatis Google Form', true),
        ];
        $seenHeaders = ['timestamp' => 1, 'email address' => 1];

        foreach ($definition['sections'] as $section) {
            foreach ($section['questions'] as $question) {
                $headers[] = $question['label'];
                $structure[] = $this->questionRow($this->uniqueHeader($question['label'], $seenHeaders), $section, $question);
            }
        }

        $writer = new Writer;
        $writer->openToFile($absolutePath);
        $writer->getCurrentSheet()->setName('Form Responses 1');
        $writer->addRow(Row::fromValues($headers));

        $writer->addNewSheetAndMakeItCurrent()->setName(SurveyFormImportService::STRUCTURE_SHEET);
        $writer->addRow(Row::fromValues(self::STRUCTURE_COLUMNS));
        foreach ($structure as $row) {
            $writer->addRow(Row::fromValues($row));
        }
        $writer->close();
    }

    /**
     * Judul kolom berulang diberi akhiran " (2)", " (3)", sama seperti pembacaan file impor.
     *
     * @param  array<string, int>  $seenHeaders
     */
    private function uniqueHeader(string $header, array &$seenHeaders): string
    {
        $key = Str::lower($header);
        $seenHeaders[$key] = ($seenHeaders[$key] ?? 0) + 1;

        return $seenHeaders[$key] > 1 ? $header.' ('.$seenHeaders[$key].')' : $header;
    }

    /**
     * @param  array{title: string, description: string}  $section
     * @param  array<string, mixed>  $question
     * @return list<string>
     */
    private function questionRow(string $column, array $section, array $question): array
    {
        $isScale = $question['type'] === 'linear_scale';
        $row = $this->structureRow(
            $column,
            $section['title'],
            $section['description'],
            $question['identity'] ? 'Data identitas' : self::TYPE_NAMES[$question['type']],
            $question['required'],
            implode(' | ', $question['options']),
            $question['allow_other'],
        );

        $row[8] = $isScale ? '1' : '';
        $row[9] = $isScale ? (string) NonLevelOneClusterCatalog::SCALE_MAX : '';
        $row[13] = $question['identity'] ? '' : ($question['cluster'] ?? '-');
        $row[14] = (string) ($question['item'] ?? '');
        $row[15] = self::SCORING_NAMES[$question['scoring']] ?? '';
        $row[16] = match ($question['expected']) {
            'ya' => 'Ya',
            'tidak' => 'Tidak',
            default => '',
        };

        return $row;
    }

    /**
     * @return list<string>
     */
    private function structureRow(string $column, string $section, string $sectionDescription, string $type, bool $required, string $options = '', bool $allowOther = false): array
    {
        return [$column, $section, $sectionDescription, $type, $required ? 'Ya' : 'Tidak', $options, $allowOther ? 'Ya' : 'Tidak', '', '', '', '', '', '', '', '', '', ''];
    }
}
