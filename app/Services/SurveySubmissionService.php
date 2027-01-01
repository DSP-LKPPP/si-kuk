<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Assessment\TukType;
use App\Models\AssessmentSession;
use App\Models\ExamSyncRequest;
use App\Models\QuestionnaireLevel;
use App\Models\SurveyAccessLink;
use App\Models\SurveyAnswer;
use App\Models\SurveyForm;
use App\Models\SurveyFormActivityLog;
use App\Models\SurveyFormVersion;
use App\Models\SurveyOption;
use App\Models\SurveyQuestion;
use App\Models\SurveySubmission;
use App\Models\SurveySubmissionIssue;
use App\Models\User;
use App\Support\AnswerRule;
use App\Support\ChoiceNote;
use App\Support\ConditionalQuestion;
use App\Support\LevelOneClusterCatalog;
use App\Support\OtherChoiceAnswer;
use App\Support\RespondentIdentity;
use App\Support\RespondentType;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SurveySubmissionService
{
    /** Penangan kendala yang namanya diketik responden. */
    public const OTHER_ISSUE_HANDLER = '__other__';

    /** Kendala yang belum ditangani atau penangannya tidak diketahui responden. */
    public const UNKNOWN_ISSUE_HANDLER = '__unknown__';

    public function resolveOrCreateFormVersion(AssessmentSession $session, string $audience): SurveyFormVersion
    {
        $version = $session->resolveActiveFormVersion($audience);

        if ($version) {
            return $version->loadMissing(['form', 'sections.questions.options']);
        }

        // Pertanyaan bawaan hanya tersedia untuk responden Level 1.
        if (! in_array($audience, RespondentType::LEVEL_ONE, true)) {
            throw ValidationException::withMessages([
                'survey' => 'Template kuesioner '.RespondentType::label($audience).' belum tersedia. Hubungi pengelola.',
            ])->redirectTo(route('home', ['tab' => 'survei']));
        }

        return SurveyFormActivityLog::withoutRecording(function () use ($session, $audience): SurveyFormVersion {
            return DB::transaction(function () use ($session, $audience): SurveyFormVersion {
                $isOnline = $session->isOnline();
                $templateCode = match ($audience) {
                    'pengawas' => 'TPL-PENGAWAS',
                    'pelaksana' => 'TPL-PELAKSANA',
                    default => $isOnline ? 'TPL-PESERTA-ONLINE' : 'TPL-PESERTA-DAERAH',
                };

                $templateName = match ($audience) {
                    'pengawas' => 'Template Kuesioner Pengawas Ujian Daerah Level 1',
                    'pelaksana' => 'Template Kuesioner Penyelenggara / Pelaksana Onsite Level 1',
                    default => $isOnline
                        ? 'Template Kuesioner Peserta Ujian Online (Daring) Level 1'
                        : 'Template Kuesioner Peserta Ujian Daerah (Onsite) Level 1',
                };

                $audienceLabel = match ($audience) {
                    'pengawas' => 'Pengawas',
                    'pelaksana' => 'Penyelenggara',
                    default => 'Peserta',
                };

                $form = SurveyForm::query()
                    ->whereNull('assessment_session_id')
                    ->where('audience', $audience)
                    ->where('code', $templateCode)
                    ->first();

                if (! $form) {
                    $form = SurveyForm::create([
                        'assessment_session_id' => null,
                        'audience' => $audience,
                        'code' => $templateCode,
                        'questionnaire_level_id' => QuestionnaireLevel::query()->where('code', LevelOneClusterCatalog::LEVEL_CODE)->value('id'),
                        'tuk_types' => $audience === 'peserta' ? TukType::equivalentsOf($isOnline ? 'online' : 'ujian_daerah') : null,
                        'name' => $templateName,
                        'description' => "Formulir evaluasi pelaksanaan Uji Kompetensi untuk {$audienceLabel}.",
                        'allow_guest' => false,
                        'is_active' => true,
                    ]);
                } else {
                    $form->update([
                        'audience' => $audience,
                        'code' => $templateCode,
                        'name' => $templateName,
                        'is_active' => true,
                    ]);
                }

                $hasQuestions = $form->versions()
                    ->whereHas('sections.questions', fn ($q) => $q->where('is_active', true))
                    ->exists();

                if (! $hasQuestions) {
                    SurveyFormBuilder::saveSections(
                        $form,
                        self::defaultTemplateSectionsFor($audience, (string) $session->delivery_mode),
                        recordActivity: false,
                    );
                }

                $version = $form->versions()->orderByDesc('version')->first();
                if ($version && $version->status !== 'published') {
                    $version->update([
                        'status' => 'published',
                        'published_at' => now(),
                    ]);
                }

                return $version->load(['form', 'sections.questions.options']);
            });
        });
    }

    /**
     * Struktur pertanyaan standar Google Form LKPP sesuai peran (Peserta Online, Peserta Daerah, Pengawas, Penyelenggara).
     */
    public static function defaultTemplateSectionsFor(string $audience, string $deliveryMode = 'ujian_daerah'): array
    {
        $yesNo = [['label' => 'Ya'], ['label' => 'Tidak']];

        if ($audience === 'pengawas') {
            return [[
                'title' => 'Evaluasi Pelaksanaan & Kesiapan TUK oleh Pengawas',
                'description' => 'Berikan penilaian objektif terhadap kesiapan sarana, prasarana, dan ketertiban pelaksanaan Uji Kompetensi.',
                'questions' => [
                    ['label' => 'Pelaksana Uji Kompetensi komunikatif dan kooperatif dalam berkoordinasi terkait persiapan dan penyelenggaraan Uji Kompetensi Level-1 PBJ.', 'type' => 'linear_scale', 'is_required' => true, 'config' => ['scale_min' => 1, 'scale_max' => 4, 'min_label' => 'Sangat Tidak Setuju', 'max_label' => 'Sangat Setuju']],
                    ['label' => 'Sarana dan prasarana Ujian di TUK (Komputer/Laptop, Infocus, dan Sound System) telah disiapkan dan berfungsi.', 'type' => 'linear_scale', 'is_required' => true, 'config' => ['scale_min' => 1, 'scale_max' => 4, 'min_label' => 'Sangat Tidak Setuju', 'max_label' => 'Sangat Setuju']],
                    ['label' => 'Spesifikasi sarana dan prasarana telah sesuai dengan Lembar Kesiapan Sarana dan Prasarana yang terlampir dalam portal ppsdm.lkpp.go.id.', 'type' => 'linear_scale', 'is_required' => true, 'config' => ['scale_min' => 1, 'scale_max' => 4, 'min_label' => 'Sangat Tidak Setuju', 'max_label' => 'Sangat Setuju']],
                    ['label' => 'Layout ruang ujian dan jarak antar Peserta Sertifikasi sesuai dengan ketentuan (jarak antar Peserta Sertifikasi minimal 1 meter).', 'type' => 'linear_scale', 'is_required' => true, 'config' => ['scale_min' => 1, 'scale_max' => 4, 'min_label' => 'Sangat Tidak Setuju', 'max_label' => 'Sangat Setuju']],
                    ['label' => 'Pelaksana Uji Kompetensi menyiapkan Teknisi IT yang memadai pada saat persiapan dan pelaksanaan Uji Kompetensi Level-1.', 'type' => 'linear_scale', 'is_required' => true, 'config' => ['scale_min' => 1, 'scale_max' => 4, 'min_label' => 'Sangat Tidak Setuju', 'max_label' => 'Sangat Setuju']],
                    ['label' => 'Peserta Sertifikasi membawa Identitas Diri Asli berupa KTP/Paspor/SIM/Kartu Tanda Pengenal Pegawai.', 'type' => 'radio', 'is_required' => true, 'options' => $yesNo],
                    ['label' => 'Terdapat kesalahan Nama, NIK, NIP/NRP atau Instansi pada Daftar Hadir.', 'type' => 'radio', 'is_required' => true, 'options' => $yesNo],
                    ['label' => 'Terdapat indikasi kecurangan pada saat pelaksanaan Uji Kompetensi Level-1 PBJ.', 'type' => 'radio', 'is_required' => true, 'options' => $yesNo],
                ],
            ]];
        }

        if ($audience === 'pelaksana') {
            return [[
                'title' => 'Evaluasi Penyelenggaraan oleh Pelaksana Uji Kompetensi',
                'description' => 'Penilaian terhadap koordinasi Pengawas Ujian dan layanan fasilitasi Direktorat Sertifikasi Profesi LKPP.',
                'questions' => [
                    ['label' => 'Pengawas Ujian melakukan koordinasi dengan panitia dari Pelaksana Uji Kompetensi untuk persiapan pelaksanaan Uji Kompetensi Level-1 PBJ', 'type' => 'radio', 'is_required' => true, 'options' => $yesNo],
                    ['label' => 'Pengawas Ujian melakukan pemeriksaan TUK paling lambat 1 (satu) hari sebelum pelaksanaan Uji Kompetensi Level-1 PBJ', 'type' => 'radio', 'is_required' => true, 'options' => $yesNo],
                    ['label' => 'Pengawas Ujian datang ke lokasi ujian 15 (lima belas) menit sebelum pelaksanaan Uji Kompetensi Level-1 PBJ', 'type' => 'radio', 'is_required' => true, 'options' => $yesNo],
                    ['label' => 'Pengawas Ujian mampu berinteraksi (komunikatif) dengan Pelaksana Uji Kompetensi dan Peserta Sertifikasi', 'type' => 'linear_scale', 'is_required' => true, 'config' => ['scale_min' => 1, 'scale_max' => 4, 'min_label' => 'Kurang Baik', 'max_label' => 'Sangat Baik']],
                    ['label' => 'Direktorat Sertifikasi Profesi telah memberikan pelayanan optimal dalam penyelenggaraan Uji Kompetensi Level-1 PBJ', 'type' => 'linear_scale', 'is_required' => true, 'config' => ['scale_min' => 1, 'scale_max' => 4, 'min_label' => 'Tidak Optimal', 'max_label' => 'Sangat Optimal']],
                    ['label' => 'Masukan/Saran', 'type' => 'textarea', 'is_required' => false, 'config' => ['placeholder' => 'Tuliskan masukan atau saran Anda…']],
                ],
            ]];
        }

        if (TukType::isOnline($deliveryMode)) {
            return [
                [
                    'title' => 'Evaluasi Pendaftaran & Kesiapan TUK Tersebar-Sewaktu (Online)',
                    'description' => 'Penilaian peserta terhadap layanan portal ppsdm.lkpp.go.id dan kesiapan pelaksanaan ujian secara daring.',
                    'questions' => [
                        ['label' => 'Pembuatan akun dan pendaftaran ujian pada ppsdm.lkpp.go.id dilakukan secara mandiri oleh Peserta', 'type' => 'radio', 'is_required' => true, 'options' => $yesNo],
                        ['label' => 'Aplikasi pembuatan akun mudah digunakan (user friendly)', 'type' => 'linear_scale', 'is_required' => true, 'config' => ['scale_min' => 1, 'scale_max' => 4, 'min_label' => 'Sangat Tidak Setuju', 'max_label' => 'Sangat Setuju']],
                        ['label' => 'Aplikasi pendaftaran ujian mudah digunakan (user friendly)', 'type' => 'linear_scale', 'is_required' => true, 'config' => ['scale_min' => 1, 'scale_max' => 4, 'min_label' => 'Sangat Tidak Setuju', 'max_label' => 'Sangat Setuju']],
                        ['label' => 'Persyaratan kesiapan Tempat Uji Kompetensi tersebar-sewaktu mudah dipenuhi', 'type' => 'linear_scale', 'is_required' => true, 'config' => ['scale_min' => 1, 'scale_max' => 4, 'min_label' => 'Sangat Tidak Setuju', 'max_label' => 'Sangat Setuju']],
                        ['label' => 'Selama pelaksanaan ujian, Peserta tidak terkendala dengan jaringan yang digunakan', 'type' => 'radio', 'is_required' => true, 'options' => $yesNo],
                        ['label' => 'Selama pelaksanaan ujian tidak terjadi pemadaman listrik', 'type' => 'radio', 'is_required' => true, 'options' => $yesNo],
                    ],
                ],
                [
                    'title' => 'Evaluasi Pengawas Ujian di BreakoutRoom & Pelaksanaan',
                    'description' => 'Penilaian terhadap pemaparan, pemeriksaan identitas, dan pendampingan Pengawas Ujian.',
                    'questions' => [
                        ['label' => 'Presentasi yang disampaikan Pengawas Ujian mudah dipahami', 'type' => 'linear_scale', 'is_required' => true, 'config' => ['scale_min' => 1, 'scale_max' => 4, 'min_label' => 'Sangat Tidak Setuju', 'max_label' => 'Sangat Setuju']],
                        ['label' => 'Demo Aplikasi yang disampaikan Pengawas Ujian mudah dipahami', 'type' => 'linear_scale', 'is_required' => true, 'config' => ['scale_min' => 1, 'scale_max' => 4, 'min_label' => 'Sangat Tidak Setuju', 'max_label' => 'Sangat Setuju']],
                        ['label' => 'Pengawas Ujian memeriksa Identitas Diri Asli Peserta Sertifikasi', 'type' => 'radio', 'is_required' => true, 'options' => $yesNo],
                        ['label' => 'Pengawas Ujian cepat tanggap memberikan solusi ketika terjadi error/hambatan', 'type' => 'linear_scale', 'is_required' => true, 'config' => ['scale_min' => 1, 'scale_max' => 4, 'min_label' => 'Sangat Tidak Setuju', 'max_label' => 'Sangat Setuju']],
                        ['label' => 'Apakah Anda lulus dalam uji kompetensi sertifikasi PBJP Level-1?', 'type' => 'radio', 'is_required' => true, 'options' => [['label' => 'Lulus'], ['label' => 'Belum Lulus']]],
                    ],
                ],
            ];
        }

        return [
            [
                'title' => 'Evaluasi Layanan Pendaftaran & Pelaksana Uji Kompetensi (Peserta)',
                'description' => 'Penilaian peserta terhadap layanan pendaftaran pada ppsdm.lkpp.go.id serta pendampingan Pelaksana Uji Kompetensi.',
                'questions' => [
                    ['label' => 'Peserta membuat akun dan mendaftar Ujian pada portal ppsdm.lkpp.go.id secara mandiri', 'type' => 'radio', 'is_required' => true, 'options' => $yesNo],
                    ['label' => 'Aplikasi pembuatan akun dan pendaftaran Ujian mudah digunakan (user friendly)', 'type' => 'linear_scale', 'is_required' => true, 'config' => ['scale_min' => 1, 'scale_max' => 4, 'min_label' => 'Sangat Tidak Setuju', 'max_label' => 'Sangat Setuju']],
                    ['label' => 'Persyaratan mengikuti Uji Kompetensi Level-1 PBJ mudah dipenuhi', 'type' => 'linear_scale', 'is_required' => true, 'config' => ['scale_min' => 1, 'scale_max' => 4, 'min_label' => 'Sangat Tidak Setuju', 'max_label' => 'Sangat Setuju']],
                    ['label' => 'Pelaksana Uji Kompetensi menginformasikan kelengkapan dokumen persyaratan dan Tata Tertib mengikuti Ujian', 'type' => 'radio', 'is_required' => true, 'options' => $yesNo],
                ],
            ],
            [
                'title' => 'Evaluasi Pengawas Ujian, Sarana TUK & Materi Ujian (Peserta)',
                'description' => 'Penilaian peserta terhadap kinerja Pengawas Ujian, fasilitas Tempat Uji Kompetensi (TUK), dan pelaksanaan ujian.',
                'questions' => [
                    ['label' => 'Presentasi dan Demo Aplikasi yang disampaikan Pengawas Ujian mudah dipahami', 'type' => 'linear_scale', 'is_required' => true, 'config' => ['scale_min' => 1, 'scale_max' => 4, 'min_label' => 'Sangat Tidak Setuju', 'max_label' => 'Sangat Setuju']],
                    ['label' => 'Pengawas Ujian mampu berinteraksi (komunikatif) dengan Peserta Sertifikasi', 'type' => 'linear_scale', 'is_required' => true, 'config' => ['scale_min' => 1, 'scale_max' => 4, 'min_label' => 'Sangat Tidak Setuju', 'max_label' => 'Sangat Setuju']],
                    ['label' => 'Pengawas Ujian cepat tanggap memberikan solusi ketika terjadi error/hambatan', 'type' => 'linear_scale', 'is_required' => true, 'config' => ['scale_min' => 1, 'scale_max' => 4, 'min_label' => 'Sangat Tidak Setuju', 'max_label' => 'Sangat Setuju']],
                    ['label' => 'Sarana utama (ruangan, komputer/laptop, mouse) telah memadai', 'type' => 'linear_scale', 'is_required' => true, 'config' => ['scale_min' => 1, 'scale_max' => 4, 'min_label' => 'Sangat Tidak Setuju', 'max_label' => 'Sangat Setuju']],
                    ['label' => 'Tempat Uji Kompetensi Level-1 bersih dan nyaman', 'type' => 'linear_scale', 'is_required' => true, 'config' => ['scale_min' => 1, 'scale_max' => 4, 'min_label' => 'Sangat Tidak Setuju', 'max_label' => 'Sangat Setuju']],
                    ['label' => 'Apakah Anda lulus dalam uji kompetensi sertifikasi PBJP Level-1?', 'type' => 'radio', 'is_required' => true, 'options' => [['label' => 'Lulus'], ['label' => 'Belum Lulus']]],
                ],
            ],
        ];
    }

    public function findExistingSubmission(AssessmentSession $session, User $user, string $audience): ?SurveySubmission
    {
        return SurveySubmission::query()
            ->where('assessment_session_id', $session->id)
            ->where('respondent_type', $audience)
            ->where(function ($query) use ($user): void {
                $query->where('user_id', $user->id)
                    ->orWhereRaw('LOWER(respondent_email) = ?', [mb_strtolower(trim((string) $user->email))]);
            })
            ->where('status', 'submitted')
            ->latest('submitted_at')
            ->first();
    }

    /**
     * Validasi isian kuesioner (identitas, kendala, dan seluruh jawaban) tanpa menyimpan apa pun.
     * Dipakai saat responden mengirim jawaban maupun pada mode demo template.
     *
     * @return array{validated: array<string, mixed>, questions: Collection<int, SurveyQuestion>, proctor_options: array<int, string>, issue_handler_options: array<int, string>}
     *
     * @throws ValidationException
     */
    public function validateSubmission(Request $request, AssessmentSession $session, SurveyFormVersion $version, string $audience): array
    {
        $version->loadMissing(['form', 'sections.questions.options']);

        $proctorOptions = $session->availableProctorOptions();
        $issueHandlerOptions = $session->availableIssueHandlerOptions();

        $proctorRules = ['nullable', 'string', 'max:191'];
        if ($proctorOptions !== []) {
            $proctorRules[] = Rule::in($proctorOptions);
        }

        // Tim kendala HANYA ada di ujian daring (TUK Sewaktu Tersebar) dan terpisah dari Pengawas
        $issueHandlerRules = ['nullable', 'string', 'max:191'];
        $otherHandlerRules = ['nullable', 'string', 'max:191'];
        if ($session->isOnline()) {
            $issueHandlerRules = ['required_if:has_issue,1', ...$issueHandlerRules, Rule::in([
                ...$issueHandlerOptions, ...$session->assignedProctorNames(), self::OTHER_ISSUE_HANDLER, self::UNKNOWN_ISSUE_HANDLER,
            ])];
            if ($request->boolean('has_issue') && $request->input('issue_handler_name') === self::OTHER_ISSUE_HANDLER) {
                $otherHandlerRules = ['required', 'string', 'max:191', 'regex:/\pL{2}/u'];
            }
        }

        $rules = [
            'respondent_name' => ['required', 'string', 'max:191'],
            'identity_number' => ['nullable', 'string', 'max:60'],
            'institution' => [$audience === 'peserta' ? 'required' : 'nullable', 'string', 'max:191'],
            'main_proctor_name' => $proctorRules,
            'facilitator_name' => ['nullable', 'string', 'max:191'],
            'age_group' => ['nullable', 'string', 'max:60'],
            'occupation' => ['nullable', 'string', 'max:120'],
            'education' => ['nullable', 'string', 'max:120'],
            'has_issue' => ['required', 'boolean'],
            'issue_handler_name' => $issueHandlerRules,
            'issue_handler_other' => $otherHandlerRules,
            'issue_description' => ['nullable', 'required_if:has_issue,1', 'string', 'max:5000'],
            'present_participants' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_attendance_matched' => ['nullable', 'boolean'],
            'attendance_notes' => ['nullable', 'string', 'max:2000'],
            'answers' => ['nullable', 'array'],
        ];

        $messages = [
            'respondent_name.required' => 'Nama lengkap wajib diisi.',
            'institution.required' => 'Asal instansi wajib diisi.',
            'main_proctor_name.in' => 'Silakan pilih Nama Pengawas dari daftar dropdown yang tersedia.',
            'issue_handler_other.*' => 'Tuliskan nama petugas atau tim yang menangani kendala.',
            'issue_handler_name.required_if' => 'Silakan pilih Tim / Petugas yang menangani kendala dari daftar dropdown.',
            'issue_handler_name.in' => 'Tim / Petugas yang menangani kendala harus dipilih dari daftar dropdown yang tersedia.',
            'issue_description.required_if' => 'Detail kendala wajib diisi apabila Anda memilih ada kendala.',
        ];

        $activeQuestions = $version->sections
            ->flatMap(fn ($section) => $section->questions->where('is_active', true)->sortBy('sort_order'))
            ->values();
        // Pertanyaan bersyarat yang tidak tampil bagi responden ini tidak divalidasi dan tidak disimpan.
        $activeQuestions = ConditionalQuestion::visible($activeQuestions, (array) $request->input('answers', []));

        foreach ($activeQuestions as $question) {
            $key = "answers.{$question->id}";
            $label = trim(strip_tags((string) $question->label)) ?: 'Pertanyaan';

            if ($question->type === 'checkbox') {
                $rules[$key] = $question->is_required ? ['required', 'array', 'min:1'] : ['nullable', 'array'];
                $messages["{$key}.required"] = "Pertanyaan \"{$label}\" wajib dipilih minimal satu.";
            } elseif (in_array($question->type, ['multiple_grid', 'checkbox_grid'], true)) {
                $rules[$key] = $question->is_required ? ['required', 'array'] : ['nullable', 'array'];
                $gridRows = array_values(array_filter(array_map(
                    fn ($row) => is_array($row) ? trim((string) ($row['label'] ?? '')) : trim((string) $row),
                    (array) ($question->config['grid_rows'] ?? [])
                )));
                if ($question->is_required) {
                    foreach ($gridRows as $rowIdx => $rowLabel) {
                        $rowRuleKey = "{$key}.{$rowIdx}";
                        $rules[$rowRuleKey] = $question->type === 'checkbox_grid'
                            ? ['required', 'array', 'min:1']
                            : ['required', 'string'];
                        $messages["{$rowRuleKey}.required"] = "Baris \"{$rowLabel}\" pada pertanyaan \"{$label}\" wajib diisi.";
                    }
                }
            } elseif ($question->type === 'number' || $question->type === 'linear_scale' || $question->type === 'rating') {
                $rules[$key] = $question->is_required ? ['required', 'numeric'] : ['nullable', 'numeric'];
                $messages["{$key}.required"] = "Pertanyaan \"{$label}\" wajib diisi.";
            } elseif ($question->type === 'date') {
                $rules[$key] = $question->is_required ? ['required', 'date'] : ['nullable', 'date'];
                $messages["{$key}.required"] = "Pertanyaan \"{$label}\" wajib diisi.";
            } elseif ($question->type === 'file') {
                $maxMb = (int) ($question->config['max_file_size'] ?? 5);
                $rules[$key] = $question->is_required
                    ? ['required', 'file', 'max:'.($maxMb * 1024)]
                    : ['nullable', 'file', 'max:'.($maxMb * 1024)];
                $messages["{$key}.required"] = "File untuk pertanyaan \"{$label}\" wajib diunggah.";
            } else {
                $rules[$key] = $question->is_required ? ['required', 'string', 'max:10000'] : ['nullable', 'string', 'max:10000'];
                $messages["{$key}.required"] = "Pertanyaan \"{$label}\" wajib diisi.";
            }

            $answerRules = AnswerRule::validationRules((string) $question->type, (array) ($question->config ?? []));
            if ($answerRules !== []) {
                $rules[$key] = [...$rules[$key], ...$answerRules];
                $hint = AnswerRule::hint((string) $question->type, (array) $question->config);
                foreach (['numeric', 'integer', 'email', 'regex', 'min', 'max'] as $rule) {
                    $messages["{$key}.{$rule}"] = "Jawaban \"{$label}\" belum sesuai. {$hint}";
                }
            }

            if (OtherChoiceAnswer::isEnabled((string) $question->type, (array) ($question->config ?? []))) {
                $rules["answers_other.{$question->id}"] = ['nullable', 'string', 'max:'.OtherChoiceAnswer::MAX_LENGTH];
            }

            if (ChoiceNote::isTriggered($question, $request->input($key))) {
                $rules["answers_note.{$question->id}"] = [ChoiceNote::isRequired($question) ? 'required' : 'nullable', 'string', 'max:'.ChoiceNote::MAX_LENGTH];
                $messages["answers_note.{$question->id}.required"] = '"'.ChoiceNote::label((array) $question->config)."\" pada pertanyaan \"{$label}\" wajib diisi.";
            }
        }

        $validated = $request->validate($rules, $messages);
        $this->ensureOtherAnswersAreFilled($validated, $activeQuestions);

        return [
            'validated' => $validated,
            'questions' => $activeQuestions,
            'proctor_options' => $proctorOptions,
            'issue_handler_options' => $issueHandlerOptions,
        ];
    }

    public function validateAndSubmit(
        Request $request,
        AssessmentSession $session,
        SurveyFormVersion $version,
        User $user,
        string $audience,
        ?SurveyAccessLink $accessLink = null,
        ?ExamSyncRequest $syncRequest = null,
    ): SurveySubmission {
        // Identitas dari database LKPP tidak bisa diganti lewat permintaan yang diubah.
        $request->merge(RespondentIdentity::lockedFor($user, $audience));

        [
            'validated' => $validated,
            'questions' => $activeQuestions,
            'proctor_options' => $proctorOptions,
        ] = $this->validateSubmission($request, $session, $version, $audience);

        if ($session->exists && $this->findExistingSubmission($session, $user, $audience)) {
            throw ValidationException::withMessages([
                'survey' => 'Anda sudah mengirimkan kuesioner untuk pelaksanaan ujian ini.',
            ]);
        }

        return DB::transaction(function () use ($request, $validated, $session, $version, $user, $audience, $accessLink, $syncRequest, $activeQuestions, $proctorOptions): SurveySubmission {
            // Dikunci agar kiriman ganda untuk pengajuan yang sama tidak tersimpan dua kali.
            if ($syncRequest !== null && ExamSyncRequest::query()->lockForUpdate()->findOrFail($syncRequest->id)->survey_submission_id !== null) {
                throw ValidationException::withMessages(['survey' => 'Anda sudah mengirimkan kuesioner untuk ujian ini.']);
            }

            $hasIssue = (bool) ($validated['has_issue'] ?? false);

            // Atribut melekat dikunci langsung dari akun login & master Data Pelaksana Ujian (tidak bisa dimanipulasi responden)
            $lockedEmail = mb_strtolower(trim((string) $user->email));
            $lockedDate = $session->starts_at?->toDateString() ?? now()->toDateString();
            $lockedExecutionLabel = $session->name;
            $lockedLocation = $session->displayLocation() ?? ($session->isOnline() ? 'Online' : null);

            $selectedProctor = trim((string) ($validated['main_proctor_name'] ?? ''));
            if ($selectedProctor === '' && count($proctorOptions) === 1) {
                $selectedProctor = $proctorOptions[0];
            }

            $submission = SurveySubmission::create([
                'survey_form_version_id' => $version->id,
                'assessment_session_id' => $session->id,
                'survey_access_link_id' => $accessLink?->id,
                'user_id' => $user->id,
                'respondent_type' => $audience,
                'respondent_name' => trim((string) $validated['respondent_name']),
                'respondent_email' => $lockedEmail,
                'assessment_date' => $lockedDate,
                'identity_number' => trim((string) ($validated['identity_number'] ?? '')) ?: null,
                'institution' => trim((string) ($validated['institution'] ?? '')) ?: null,
                'location' => $lockedLocation,
                'execution_label' => $lockedExecutionLabel,
                'main_proctor_name' => $selectedProctor !== '' ? $selectedProctor : null,
                'facilitator_name' => trim((string) ($validated['facilitator_name'] ?? '')) ?: null,
                'age_group' => trim((string) ($validated['age_group'] ?? '')) ?: null,
                'occupation' => trim((string) ($validated['occupation'] ?? '')) ?: null,
                'education' => trim((string) ($validated['education'] ?? '')) ?: null,
                'has_issue' => $hasIssue,
                'status' => $syncRequest === null ? 'submitted' : SurveySubmission::STATUS_AWAITING_EXAM,
                'completion_percentage' => 100,
                'started_at' => now(),
                'submitted_at' => now(),
                'metadata' => [
                    'source' => match (true) {
                        $accessLink !== null => 'access_link',
                        $syncRequest !== null => 'self_service',
                        default => 'portal',
                    },
                    'submitted_via' => 'web_form',
                    // Jumlah hadir belum punya ujian untuk disimpan, jadi dicatat bersama jawabannya.
                    ...($syncRequest !== null && $audience === 'pengawas' ? ['attendance' => Arr::only($validated, ['present_participants', 'is_attendance_matched', 'attendance_notes'])] : []),
                ],
            ]);
            $syncRequest?->update(['survey_submission_id' => $submission->id]);

            if ($hasIssue && filled($validated['issue_description'] ?? null)) {
                $selectedHandler = null;
                if ($session->isOnline()) {
                    $rawHandler = trim((string) ($validated['issue_handler_name'] ?? ''));
                    $selectedHandler = match ($rawHandler) {
                        self::OTHER_ISSUE_HANDLER => trim((string) $validated['issue_handler_other']),
                        self::UNKNOWN_ISSUE_HANDLER, '' => null,
                        default => $rawHandler,
                    };
                }

                SurveySubmissionIssue::create([
                    'assessment_session_id' => $session->id,
                    'survey_submission_id' => $submission->id,
                    'respondent_type' => $audience,
                    'has_issue' => true,
                    'issue_handler_name' => $selectedHandler,
                    'issue_description' => trim((string) $validated['issue_description']),
                    'reported_at' => now(),
                ]);
            }

            $rawAnswers = (array) ($validated['answers'] ?? []);
            $otherAnswers = (array) ($validated['answers_other'] ?? []);

            foreach ($activeQuestions as $question) {
                $rawValue = $request->hasFile("answers.{$question->id}")
                    ? $request->file("answers.{$question->id}")
                    : ($rawAnswers[$question->id] ?? null);

                if (in_array($question->type, OtherChoiceAnswer::CHOICE_TYPES, true)) {
                    $rawValue = OtherChoiceAnswer::resolve(
                        $rawValue,
                        OtherChoiceAnswer::isEnabled((string) $question->type, (array) ($question->config ?? []))
                            ? (string) ($otherAnswers[$question->id] ?? '')
                            : null,
                    );
                }

                if ($rawValue === null || $rawValue === '' || $rawValue === []) {
                    continue;
                }

                $this->storeQuestionAnswer($submission, $question, $rawValue, $validated['answers_note'][$question->id] ?? null);
            }

            if (! $session->exists) {
                return $submission;
            }

            if ($audience === 'pengawas' && $session->isAttendanceManagedByMetabase()) {
                // Jumlah hadir milik BAP di PPSDM, jadi pengawas hanya menambahkan catatan.
                if (filled($validated['attendance_notes'] ?? null)) {
                    $session->update(['attendance_notes' => trim((string) $validated['attendance_notes'])]);
                }
            } elseif ($audience === 'pengawas' && array_key_exists('present_participants', $validated) && $validated['present_participants'] !== null) {
                $presentCount = (int) $validated['present_participants'];
                $isMatched = array_key_exists('is_attendance_matched', $validated) && $validated['is_attendance_matched'] !== null
                    ? (bool) $validated['is_attendance_matched']
                    : ($session->registered_participants !== null ? ((int) $session->registered_participants === $presentCount) : true);

                $session->update([
                    'present_participants' => $presentCount,
                    'is_attendance_matched' => $isMatched,
                    'attendance_notes' => trim((string) ($validated['attendance_notes'] ?? '')) ?: $session->attendance_notes,
                    'attendance_recorded_by' => $user->id,
                    'attendance_recorded_at' => now(),
                ]);
            }

            if ($accessLink) {
                $accessLink->increment('submission_count');
            }

            $profileUpdates = [];
            if (blank($user->identity_number) && filled($submission->identity_number)) {
                $profileUpdates['identity_number'] = $submission->identity_number;
            }
            if (blank($user->institution) && filled($submission->institution)) {
                $profileUpdates['institution'] = $submission->institution;
            }
            if ($profileUpdates !== []) {
                $user->fill($profileUpdates)->save();
                AccountLinkingService::linkUserToLegacyData($user);
            }

            app(SurveyResultImportService::class)->syncAssessmentSessionFromSubmissions((int) $session->id);

            return $submission;
        });
    }

    /**
     * Opsi "Lainnya" yang dipilih wajib disertai jawaban tertulis.
     *
     * @param  array<string, mixed>  $validated
     * @param  Collection<int, SurveyQuestion>  $questions
     *
     * @throws ValidationException
     */
    private function ensureOtherAnswersAreFilled(array $validated, Collection $questions): void
    {
        $errors = [];

        foreach ($questions as $question) {
            if (! OtherChoiceAnswer::isEnabled((string) $question->type, (array) ($question->config ?? []))) {
                continue;
            }

            $rawValue = $validated['answers'][$question->id] ?? null;
            $otherText = trim((string) ($validated['answers_other'][$question->id] ?? ''));

            if (OtherChoiceAnswer::isSelected($rawValue) && $otherText === '') {
                $label = trim(strip_tags((string) $question->label)) ?: 'Pertanyaan';
                $errors["answers_other.{$question->id}"] = 'Tuliskan jawaban "'.OtherChoiceAnswer::label((array) $question->config)."\" untuk pertanyaan \"{$label}\".";
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function storeQuestionAnswer(SurveySubmission $submission, SurveyQuestion $question, mixed $rawValue, ?string $note = null): void
    {
        $optionsById = $question->options->keyBy('id');

        if (in_array($question->type, ['radio', 'select'], true)) {
            $selectedOption = $optionsById->get((int) $rawValue)
                ?? $question->options->firstWhere('label', (string) $rawValue)
                ?? $question->options->firstWhere('value', (string) $rawValue);

            $answer = SurveyAnswer::create([
                'survey_submission_id' => $submission->id,
                'survey_question_id' => $question->id,
                'value_text' => $selectedOption ? $selectedOption->label : (string) $rawValue,
                'value_json' => filled($note) ? ['note' => trim($note)] : null,
            ]);

            if ($selectedOption instanceof SurveyOption) {
                $answer->options()->sync([$selectedOption->id]);
            }

            return;
        }

        if ($question->type === 'checkbox' && is_array($rawValue)) {
            $selectedOptionIds = [];
            $selectedLabels = [];

            foreach ($rawValue as $item) {
                $option = $optionsById->get((int) $item)
                    ?? $question->options->firstWhere('label', (string) $item)
                    ?? $question->options->firstWhere('value', (string) $item);

                if ($option instanceof SurveyOption) {
                    $selectedOptionIds[] = $option->id;
                    $selectedLabels[] = $option->label;
                } elseif (is_scalar($item) && trim((string) $item) !== '') {
                    $selectedLabels[] = trim((string) $item);
                }
            }

            $answer = SurveyAnswer::create([
                'survey_submission_id' => $submission->id,
                'survey_question_id' => $question->id,
                'value_text' => implode(', ', $selectedLabels),
                'value_json' => $selectedLabels,
            ]);

            if ($selectedOptionIds !== []) {
                $answer->options()->sync(array_values(array_unique($selectedOptionIds)));
            }

            return;
        }

        if (in_array($question->type, ['multiple_grid', 'checkbox_grid'], true) && is_array($rawValue)) {
            $gridRows = array_values(array_filter(array_map(
                fn ($row) => is_array($row) ? trim((string) ($row['label'] ?? '')) : trim((string) $row),
                (array) ($question->config['grid_rows'] ?? [])
            )));

            $mappedGrid = [];
            $summaryParts = [];

            foreach ($rawValue as $rowIndex => $choice) {
                $rowLabel = $gridRows[(int) $rowIndex] ?? 'Baris '.((int) $rowIndex + 1);
                if (is_array($choice)) {
                    $cleanChoices = array_values(array_filter(array_map(fn ($v) => trim((string) $v), $choice)));
                    if ($cleanChoices !== []) {
                        $mappedGrid[$rowLabel] = $cleanChoices;
                        $summaryParts[] = "{$rowLabel}: ".implode(', ', $cleanChoices);
                    }
                } else {
                    $cleanChoice = trim((string) $choice);
                    if ($cleanChoice !== '') {
                        $mappedGrid[$rowLabel] = $cleanChoice;
                        $summaryParts[] = "{$rowLabel}: {$cleanChoice}";
                    }
                }
            }

            SurveyAnswer::create([
                'survey_submission_id' => $submission->id,
                'survey_question_id' => $question->id,
                'value_text' => implode(' | ', $summaryParts),
                'value_json' => $mappedGrid,
            ]);

            return;
        }

        if (in_array($question->type, ['number', 'linear_scale', 'rating'], true)) {
            SurveyAnswer::create([
                'survey_submission_id' => $submission->id,
                'survey_question_id' => $question->id,
                'value_number' => (float) $rawValue,
                'value_text' => (string) $rawValue,
            ]);

            return;
        }

        if ($question->type === 'date') {
            SurveyAnswer::create([
                'survey_submission_id' => $submission->id,
                'survey_question_id' => $question->id,
                'value_date' => (string) $rawValue,
                'value_text' => (string) $rawValue,
            ]);

            return;
        }

        if ($question->type === 'file' && $rawValue instanceof UploadedFile) {
            $path = $rawValue->store('survey-answer-uploads', 'public');

            SurveyAnswer::create([
                'survey_submission_id' => $submission->id,
                'survey_question_id' => $question->id,
                'value_text' => $rawValue->getClientOriginalName(),
                'value_json' => [
                    'path' => $path,
                    'original_name' => $rawValue->getClientOriginalName(),
                    'mime_type' => $rawValue->getClientMimeType(),
                    'size' => $rawValue->getSize(),
                ],
            ]);

            return;
        }

        SurveyAnswer::create([
            'survey_submission_id' => $submission->id,
            'survey_question_id' => $question->id,
            'value_text' => is_scalar($rawValue) ? trim((string) $rawValue) : json_encode($rawValue),
        ]);
    }
}
