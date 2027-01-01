<?php

declare(strict_types=1);

use App\Filament\Pages\QuestionnaireReport;
use App\Http\Controllers\AdminSurveyFormController;
use App\Http\Controllers\AssessmentReportDocumentController;
use App\Http\Controllers\ExamSyncRequestController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\LoginCodeController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PasswordSetupController;
use App\Http\Controllers\PortalAuthController;
use App\Http\Controllers\PortalHomeController;
use App\Http\Controllers\SupportTicketController;
use App\Http\Controllers\SurveyAccessController;
use App\Http\Controllers\SurveyFormDemoController;
use App\Http\Middleware\EnsureAdminPanelAccess;
use App\Http\Middleware\EnsureTermsAccepted;
use App\Models\SurveyImportBatch;
use App\Services\SurveyResultImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [PortalHomeController::class, 'index'])->middleware(EnsureTermsAccepted::class)->name('home');
Route::get('/kode-masuk/denyut', [LoginCodeController::class, 'pulse'])->withoutMiddleware('web')->middleware('signed:relative')->name('login-codes.pulse');
Route::get('/syarat-ketentuan', [LegalController::class, 'terms'])->name('legal.terms');
Route::get('/kebijakan-privasi', [LegalController::class, 'privacy'])->name('legal.privacy');

Route::middleware('guest')->group(function (): void {
    Route::get('/masuk', [PortalAuthController::class, 'showLogin'])->name('portal.login');
    Route::post('/masuk', [PortalAuthController::class, 'login'])->name('portal.login.store');
    Route::post('/masuk/email', [PortalAuthController::class, 'checkEmail'])->middleware('throttle:60,1,email-check')->name('portal.email.check');
    Route::get('/masuk/akun-tidak-ditemukan', [PortalAuthController::class, 'showAccountMissing'])->name('portal.account-missing');
    Route::post('/masuk/daftar-mandiri', [PortalAuthController::class, 'startRegistration'])->middleware('throttle:60,1,register-start')->name('portal.register.start');
    Route::get('/masuk/verifikasi', [PortalAuthController::class, 'showVerifyEmail'])->name('portal.email.verify');
    Route::post('/masuk/verifikasi', [PortalAuthController::class, 'verifyEmail'])->middleware('throttle:60,1,email-verify')->name('portal.email.verify.store');
    Route::post('/masuk/verifikasi/kirim-ulang', [PortalAuthController::class, 'resendCode'])->middleware('throttle:60,1,email-resend')->name('portal.email.resend');
    Route::get('/masuk/kode-admin', [LoginCodeController::class, 'create'])->name('portal.login-code');
    Route::post('/masuk/kode-admin', [LoginCodeController::class, 'store'])->middleware('throttle:60,1,login-code')->name('portal.login-code.store');
    Route::post('/masuk/kode-admin/minta', [LoginCodeController::class, 'requestCode'])->middleware('throttle:20,1,login-code-request')->name('portal.login-code.request');
    Route::get('/masuk/kode-admin/status', [LoginCodeController::class, 'status'])->name('portal.login-code.status');
    Route::get('/daftar', [PortalAuthController::class, 'showRegister'])->name('portal.register');
    Route::post('/daftar', [PortalAuthController::class, 'register'])->name('portal.register.store');
    Route::get('/auth/google', [PortalAuthController::class, 'redirectToGoogle'])->name('portal.auth.google');
    Route::get('/auth/google/callback', [PortalAuthController::class, 'handleGoogleCallback'])->name('portal.auth.google.callback');

    Route::get('/lupa-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/lupa-password', [PasswordResetController::class, 'store'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:6,1')->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/persetujuan', [LegalController::class, 'showConsent'])->name('portal.consent');
    Route::post('/persetujuan', [LegalController::class, 'acceptConsent'])->name('portal.consent.store');
    Route::get('/buat-password', [PasswordSetupController::class, 'edit'])->name('portal.password.setup');
    Route::post('/buat-password', [PasswordSetupController::class, 'update'])->middleware('throttle:6,1')->name('portal.password.setup.store');
    Route::post('/keluar', [PortalAuthController::class, 'logout'])->name('portal.logout');
});

Route::middleware(['auth', EnsureTermsAccepted::class])->group(function (): void {
    Route::put('/profil', [PortalAuthController::class, 'updateProfile'])->name('portal.profile.update');
    Route::put('/profil/password', [PortalAuthController::class, 'updatePassword'])->middleware('throttle:6,1')->name('portal.profile.password');
    Route::post('/profil/sinkron-data-lama', [PortalAuthController::class, 'syncLegacyAccount'])->name('portal.profile.sync-legacy');
    Route::post('/bantuan/laporan', [SupportTicketController::class, 'store'])->middleware('throttle:10,1')->name('portal.support.store');
    Route::post('/ujian-mandiri', [ExamSyncRequestController::class, 'store'])->middleware('throttle:10,1')->name('portal.exam-sync.store');
    Route::get('/ujian-mandiri/{examSyncRequest}/kuesioner', [ExamSyncRequestController::class, 'open'])->name('portal.exam-sync.open');
    Route::post('/ujian-mandiri/{examSyncRequest}/kuesioner', [ExamSyncRequestController::class, 'submit'])->name('portal.exam-sync.submit');
    Route::post('/ujian-mandiri/{examSyncRequest}/sync', [ExamSyncRequestController::class, 'sync'])->middleware('throttle:10,1')->name('portal.exam-sync.sync');
    Route::get('/program/{assessmentSession:code}/kuesioner', [PortalHomeController::class, 'openProgram'])->name('portal.program.open');
    Route::post('/program/{assessmentSession:code}/kuesioner', [PortalHomeController::class, 'submitProgram'])->name('portal.program.submit');
});

Route::middleware(['auth', EnsureAdminPanelAccess::class])->prefix('admin')->group(function (): void {
    // Alamat laporan lama (satu halaman per level dan pengisi) dialihkan ke tab Hasil Kuesioner.
    foreach ([
        'participant-survey-report' => ['level_1', 'peserta'],
        'supervisor-survey-report' => ['level_1', 'pengawas'],
        'organizer-survey-report' => ['level_1', 'pelaksana'],
        'non-level-one-participant-survey-report' => ['non_level_1', 'peserta'],
        'assessor-survey-report' => ['non_level_1', 'asesor'],
        'non-level-one-supervisor-survey-report' => ['non_level_1', 'pengawas'],
        'non-level-one-organizer-survey-report' => ['non_level_1', 'pelaksana'],
        'service-team-survey-report' => ['non_level_1', 'tim_layanan'],
    ] as $oldPath => [$levelCode, $audience]) {
        Route::get($oldPath, fn (Request $request): RedirectResponse => redirect()->to(QuestionnaireReport::getUrl(
            [...$request->query(), 'kuesioner' => $levelCode, 'pengisi' => $audience],
            panel: 'admin',
        )));
    }

    Route::get('/assessment-sessions/{assessmentSession}/berita-acara', AssessmentReportDocumentController::class)->name('admin.assessment-sessions.report-document');

    Route::post('/survey-forms/custom-store', [AdminSurveyFormController::class, 'store'])->name('admin.survey-forms.store');
    Route::put('/survey-forms/{surveyForm}/custom-update', [AdminSurveyFormController::class, 'update'])->name('admin.survey-forms.update');

    Route::post('/survey-forms/pratinjau', [SurveyFormDemoController::class, 'draft'])->name('admin.survey-forms.draft-preview');
    Route::get('/survey-forms/{surveyForm}/coba', [SurveyFormDemoController::class, 'preview'])->name('admin.survey-forms.preview');
    Route::get('/survey-forms/{surveyForm}/demo', [SurveyFormDemoController::class, 'show'])->name('admin.survey-forms.demo');
    Route::post('/survey-forms/{surveyForm}/demo', [SurveyFormDemoController::class, 'submit'])->name('admin.survey-forms.demo.submit');
    Route::get('/survey-forms/{surveyForm}/demo/selesai', [SurveyFormDemoController::class, 'result'])->name('admin.survey-forms.demo.result');

    Route::get('/import-batches/{batch}/progress', function (SurveyImportBatch $batch): JsonResponse {
        $batch = SurveyResultImportService::advanceBatchIfStalled($batch, 60);
        $total = max(1, (int) $batch->total_rows);
        $processed = min($total, (int) $batch->processed_rows);
        $isFinished = in_array($batch->status, ['completed', 'completed_with_errors', 'failed'], true);

        return response()->json([
            'id' => $batch->id,
            'status' => $batch->status,
            'filename' => $batch->original_filename,
            'total' => (int) $batch->total_rows,
            'processed' => $processed,
            'success' => (int) $batch->success_rows,
            'failed' => (int) $batch->failed_rows,
            'percent' => $isFinished ? 100 : (int) round(($processed / $total) * 100),
            'is_finished' => $isFinished,
            'error_summary' => $batch->error_summary,
        ]);
    })->name('admin.import-batches.progress');

    Route::post('/import-batches/{batch}/dismiss', function (SurveyImportBatch $batch): JsonResponse {
        session(['dismissed_import_batch_id' => $batch->id]);

        return response()->json(['ok' => true]);
    })->name('admin.import-batches.dismiss');
});

Route::get('/k/{token}', SurveyAccessController::class)->name('survey.access');
Route::post('/k/{token}', [SurveyAccessController::class, 'submit'])->name('survey.access.submit');
