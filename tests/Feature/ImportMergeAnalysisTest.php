<?php

namespace Tests\Feature;

use App\Services\SurveyFormImportService;
use App\Services\SurveyResultImportService;
use Tests\TestCase;

class ImportMergeAnalysisTest extends TestCase
{
    public function test_analyze_excel_files(): void
    {
        $out = "";
        $sets = [];
        foreach (["Peserta-Onsite","Pengawas","Penyelenggara","Peserta-Online"] as $name) {
            $d = SurveyFormImportService::readData("sempel/$name.xlsx", "local");
            $idx = [];
            foreach ($d["headers"] as $i => $h) {
                $t = SurveyResultImportService::metadataTargetForHeader((string)$h);
                if ($t) { $idx[$t] = $i; }
            }
            $out .= "=== $name headers mapped:\n" . print_r($idx, true) . "\n";
            
            $combos = [];
            foreach ($d["rows"] as $row) {
                $pel = isset($idx["metadata:pelaksana"]) ? trim((string)($row[$idx["metadata:pelaksana"]] ?? "")) : "MISSING_PELAKSANA";
                $raw = isset($idx["metadata:assessment_date"]) ? ($row[$idx["metadata:assessment_date"]] ?? "") : "";
                $date = SurveyResultImportService::parseDate($raw) ?? "RAW:".trim((string)$raw);
                $combos["$pel|$date"] = ($combos["$pel|$date"] ?? 0) + 1;
            }
            ksort($combos);
            $sets[$name] = $combos;
            $this->assertNotEmpty($combos, "$name has combos");
            $out .= "=== $name (".count($combos)." combos)\n";
            foreach ($combos as $k => $c) { $out .= "   $k => $c\n"; }
        }
        $out .= "\n=== overlap Peserta-Onsite vs Pengawas\n";
        $overlap1 = array_intersect_key($sets["Peserta-Onsite"], $sets["Pengawas"]);
        $out .= print_r($overlap1, true) . "\n";
        $out .= "\n=== overlap Peserta-Onsite vs Penyelenggara\n";
        $overlap2 = array_intersect_key($sets["Peserta-Onsite"], $sets["Penyelenggara"]);
        $out .= print_r($overlap2, true) . "\n";
        
        file_put_contents("C:/Users/rbnse/AppData/Local/Temp/opencode/analysis_result.txt", $out);
        
        $this->assertNotEmpty($overlap1, "Should have overlap with Pengawas");
        $this->assertNotEmpty($overlap2, "Should have overlap with Penyelenggara");
    }
}