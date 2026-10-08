<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\QuestionnaireLevel;
use App\Models\QuestionnaireType;
use App\Models\SurveyForm;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class QuestionnaireTemplateSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $type = QuestionnaireType::updateOrCreate(
                ['code' => 'uji_kompetensi'],
                [
                    'name' => 'Kuesioner Uji Kompetensi',
                    'description' => 'Kuesioner evaluasi kegiatan Uji Kompetensi.',
                    'is_active' => true,
                ],
            );

            $level = QuestionnaireLevel::updateOrCreate(
                ['code' => 'level_1'],
                [
                    'name' => 'Level 1',
                    'sort_order' => 1,
                    'is_active' => true,
                ],
            );

            // Master/template only. It is intentionally not attached to a Program Ujian.
            $form = SurveyForm::withTrashed()->updateOrCreate(
                ['code' => 'TPL-PELAKSANA-UJIAN-DAERAH-L1'],
                [
                    'assessment_session_id' => null,
                    'name' => 'Template Kuesioner Pelaksana Ujian Daerah — Level 1',
                    'description' => 'Template pertanyaan untuk Pelaksana Ujian Daerah/Onsite. Data program, tanggal, lokasi, pengawas, fasilitator, dan email tidak diulang sebagai pertanyaan karena berasal dari konteks Program Ujian dan akun pengguna.',
                    'audience' => 'pelaksana',
                    'allow_guest' => false,
                    'is_active' => true,
                    'deleted_at' => null,
                ],
            );

            $version = $form->versions()->firstOrCreate(
                ['version' => 1],
                [
                    'status' => 'draft',
                    'change_summary' => 'Template awal berdasarkan spreadsheet Kuesioner untuk Pelaksana Ujian Sertifikasi Kompetensi Level-1.',
                ],
            );

            // Keep the seed idempotent. If version 1 already contains questions,
            // do not destroy existing author edits on a subsequent db:seed.
            if ($version->sections()->exists()) {
                return;
            }

            $scaleConfig = [
                'scale_min' => 1,
                'scale_max' => 5,
                'min_label' => 'Sangat tidak baik',
                'max_label' => 'Sangat baik',
            ];

            $pengawasQuestions = [
                'Pengawas Ujian melakukan koordinasi dengan panitia dari Pelaksana Uji Kompetensi untuk persiapan pelaksanaan Uji Kompetensi Level-1 PBJ.',
                'Pengawas Ujian melakukan pemeriksaan TUK paling lambat 1 (satu) hari sebelum pelaksanaan Uji Kompetensi Level-1 PBJ.',
                'Pengawas Ujian datang ke lokasi ujian 15 (lima belas) menit sebelum pelaksanaan Uji Kompetensi Level-1 PBJ.',
                'Pengawas Ujian memeriksa buku regulasi, modul pelatihan, serta identitas Peserta Sertifikasi.',
                'Pengawas Ujian mampu berinteraksi (komunikatif) dengan Pelaksana Uji Kompetensi dan Peserta Sertifikasi.',
                'Pengawas Ujian mematuhi tata tertib untuk tidak memainkan gadget (handphone, tablet, pemutar musik) pada saat Uji Kompetensi Level-1 PBJ berlangsung.',
                'Pengawas Ujian tidak meminta pembayaran/fasilitas tambahan di luar ketentuan.',
            ];

            $pelaksanaanQuestions = [
                'Informasi mengenai Uji Kompetensi Level-1 PBJ mudah ditemukan dan dipahami.',
                'Staf LKPP bersikap baik dalam memberikan respon terhadap fasilitasi Uji Kompetensi.',
                'Staf LKPP mudah dihubungi melalui telepon, email, maupun sarana komunikasi lainnya.',
                'Ketentuan batas waktu Pelaksana Uji Kompetensi memeriksa persyaratan dan menyetujui Peserta Sertifikasi Kompetensi Level-1 yang memenuhi persyaratan paling lambat 3 (tiga) hari sebelum tanggal pelaksanaan Uji Kompetensi sudah ideal dan tidak memberatkan.',
                'Proses pengajuan permohonan Uji Kompetensi Level-1 dan approval Peserta Sertifikasi melalui portal ppsdm.lkpp.go.id berfungsi dengan baik.',
                'Pengajuan permohonan Uji Kompetensi Level-1 melalui portal ppsdm.lkpp.go.id mudah dilakukan.',
                'Direktorat Sertifikasi Profesi telah memberikan pelayanan optimal dalam penyelenggaraan Uji Kompetensi Level-1 PBJ.',
            ];

            $this->createScaleSection(
                $version,
                'PENDAPAT-PENGAWAS',
                'Pendapat terhadap Pengawas Ujian',
                'Berikan penilaian berdasarkan pengalaman Anda selama persiapan dan pelaksanaan Uji Kompetensi.',
                $pengawasQuestions,
                $scaleConfig,
                1,
            );

            $this->createScaleSection(
                $version,
                'PENDAPAT-PELAKSANAAN',
                'Pendapat terhadap Pelaksanaan Uji Kompetensi',
                'Berikan penilaian terhadap informasi, fasilitasi, proses administrasi, dan pelayanan penyelenggaraan Uji Kompetensi.',
                $pelaksanaanQuestions,
                $scaleConfig,
                2,
            );

            $saranSection = $version->sections()->create([
                'code' => 'MASUKAN-SARAN',
                'title' => 'Masukan dan Saran',
                'description' => 'Sampaikan masukan atau saran untuk meningkatkan penyelenggaraan Uji Kompetensi.',
                'sort_order' => 3,
            ]);

            $saranSection->questions()->create([
                'code' => 'Q-SARAN',
                'type' => 'textarea',
                'label' => 'Masukan/Saran',
                'help_text' => 'Opsional. Silakan sampaikan masukan, kendala, atau saran perbaikan.',
                'is_required' => false,
                'is_active' => true,
                'sort_order' => 1,
                'config' => [
                    'placeholder' => 'Tulis masukan atau saran Anda…',
                ],
            ]);
        });
    }

    private function createScaleSection(
        $version,
        string $code,
        string $title,
        string $description,
        array $questions,
        array $scaleConfig,
        int $sortOrder,
    ): void {
        $section = $version->sections()->create([
            'code' => $code,
            'title' => $title,
            'description' => $description,
            'sort_order' => $sortOrder,
        ]);

        foreach ($questions as $index => $label) {
            $section->questions()->create([
                'code' => 'Q-' . str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                'type' => 'linear_scale',
                'label' => $label,
                'help_text' => 'Nilai 1 = sangat tidak baik, sedangkan nilai 5 = sangat baik.',
                'is_required' => true,
                'is_active' => true,
                'sort_order' => $index + 1,
                'config' => $scaleConfig,
            ]);
        }
    }
}
