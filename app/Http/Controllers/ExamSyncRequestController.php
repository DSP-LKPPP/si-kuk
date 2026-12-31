<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Assessment\ExamScheme;
use App\Enums\Assessment\ExamSyncStatus;
use App\Enums\Assessment\TukType;
use App\Models\ExamSyncRequest;
use App\Services\ExamSyncRequestService;
use App\Services\SurveySubmissionService;
use App\Support\RespondentType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Jalur mandiri bagi orang yang ujiannya belum tampil: mengisi data ujian sendiri, mengisi kuesioner,
 * dan mengajukan sync agar jawabannya dihubungkan ke data PPSDM.
 */
class ExamSyncRequestController extends Controller
{
    public const TAB = 'mandiri';

    /** Ujian yang lebih lama dari ini tidak lagi diterima lewat jalur mandiri. */
    public const MAX_EXAM_AGE_DAYS = 30;

    /** Metabase dan penyimpanan pesertanya bisa lebih lama dari batas bawaan PHP. */
    private const MAX_SYNC_SECONDS = 120;

    public function __construct(private readonly ExamSyncRequestService $syncRequests) {}

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->account_status === 'approved' && ! $user->hasAdminPanelAccess(), 403);

        // NIK dari PPSDM tidak bisa diganti lewat formulir ini.
        if ($user->isManagedByMetabase() && filled($user->identity_number)) {
            $request->merge(['identity_number' => $user->identity_number]);
        }

        $data = $request->validateWithBag('examSync', [
            'respondent_type' => ['required', Rule::in(RespondentType::LEVEL_ONE)],
            'exam_scheme' => ['required', Rule::enum(ExamScheme::class)],
            'delivery_mode' => ['required', Rule::enum(TukType::class)],
            'exam_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:'.today()->subDays(self::MAX_EXAM_AGE_DAYS)->toDateString()],
            'organizer_name' => ['required', 'string', 'min:3', 'max:191'],
            'identity_number' => ['required', 'string', 'max:50', 'regex:/^[0-9 ]{8,}$/'],
        ], [
            'respondent_type.*' => 'Pilih peran Anda pada ujian ini.',
            'exam_scheme.*' => 'Pilih skema ujiannya.',
            'delivery_mode.*' => 'Pilih jenis tempat ujiannya.',
            'exam_date.required' => 'Isi tanggal ujiannya.',
            'exam_date.before_or_equal' => 'Kuesioner baru bisa diisi mulai hari ujian.',
            'exam_date.*' => 'Tanggal ujian paling lama '.self::MAX_EXAM_AGE_DAYS.' hari yang lalu.',
            'organizer_name.*' => 'Isi nama penyelenggara ujian, 3 sampai 191 karakter.',
            'identity_number.*' => 'Isi NIK atau NIP dengan angka, minimal 8 digit.',
        ]);
        $data['identity_number'] = str_replace(' ', '', $data['identity_number']);
        $data['organizer_name'] = trim($data['organizer_name']);
        $scheme = ExamScheme::from($data['exam_scheme']);

        $session = $this->syncRequests->findExam($user, $data['respondent_type'], $data['exam_date'], $scheme, $data['organizer_name']);

        if ($session !== null) {
            return redirect()->route('portal.program.open', ['assessmentSession' => $session, 'role' => $data['respondent_type']]);
        }

        $syncRequest = $this->syncRequests->claim($user, $data);

        return $syncRequest === null
            ? $this->backToTab()->withErrors(['survey' => 'Anda sudah mengisi kuesioner. Setiap orang hanya bisa mengisi satu kali sampai data ujiannya terhubung.'])
            : redirect()->route('portal.exam-sync.open', $syncRequest);
    }

    public function open(Request $request, ExamSyncRequest $examSyncRequest, SurveySubmissionService $submissions): View|RedirectResponse
    {
        if (($redirect = $this->redirectUnlessFillable($request, $examSyncRequest)) !== null) {
            return $redirect;
        }

        $session = $this->syncRequests->draftSession($examSyncRequest);
        $version = $submissions->resolveOrCreateFormVersion($session, $examSyncRequest->respondent_type);

        // NIK dari langkah sebelumnya tidak perlu diketik dua kali.
        $user = clone $request->user();
        $user->identity_number = $user->identity_number ?: $examSyncRequest->identity_number;

        return view('survey.access', [
            'link' => null,
            'program' => $session,
            'form' => $version->form,
            'version' => $version,
            'audience' => $examSyncRequest->respondent_type,
            'user' => $user,
            'submitUrl' => route('portal.exam-sync.submit', $examSyncRequest),
        ]);
    }

    public function submit(Request $request, ExamSyncRequest $examSyncRequest, SurveySubmissionService $submissions): RedirectResponse
    {
        if (($redirect = $this->redirectUnlessFillable($request, $examSyncRequest)) !== null) {
            return $redirect;
        }

        $session = $this->syncRequests->draftSession($examSyncRequest);
        $version = $submissions->resolveOrCreateFormVersion($session, $examSyncRequest->respondent_type);
        $submissions->validateAndSubmit($request, $session, $version, $request->user(), $examSyncRequest->respondent_type, syncRequest: $examSyncRequest);
        $this->syncRequests->match($examSyncRequest->refresh());

        return $this->backToTab()->with('status', 'Terima kasih! Jawaban kuesioner Anda sudah tersimpan. '.$examSyncRequest->statusMessage());
    }

    public function sync(Request $request, ExamSyncRequest $examSyncRequest): RedirectResponse
    {
        abort_unless($examSyncRequest->user_id === $request->user()->id, 404);

        if ($examSyncRequest->status !== ExamSyncStatus::Pending) {
            return $this->backToTab()->with('status', $examSyncRequest->statusMessage());
        }

        if (($retryAt = $examSyncRequest->userRetryAt()) !== null) {
            return $this->backToTab()->withErrors(['survey' => 'Anda sudah mencoba hari ini. Coba lagi '.$retryAt->translatedFormat('l, d M Y, H.i').'. Pengelola juga sudah menerima pengajuan Anda.']);
        }

        set_time_limit(self::MAX_SYNC_SECONDS);
        $examSyncRequest->update(['user_attempted_at' => now()]);

        return $this->syncRequests->sync($examSyncRequest, $request->user()->id)
            ? $this->backToTab()->with('status', $examSyncRequest->statusMessage())
            : $this->backToTab()->withErrors(['survey' => $examSyncRequest->statusMessage()]);
    }

    private function redirectUnlessFillable(Request $request, ExamSyncRequest $examSyncRequest): ?RedirectResponse
    {
        $user = $request->user();
        abort_unless($examSyncRequest->user_id === $user->id && $user->account_status === 'approved', 404);

        if ($examSyncRequest->survey_submission_id !== null) {
            return $this->backToTab()->with('status', 'Anda sudah mengisi kuesioner untuk ujian ini.');
        }

        // Datanya bisa saja masuk di antara pengajuan dan pengisian.
        $this->syncRequests->match($examSyncRequest);

        return match ($examSyncRequest->status) {
            ExamSyncStatus::Completed => redirect()->route('portal.program.open', ['assessmentSession' => $examSyncRequest->assessmentSession, 'role' => $examSyncRequest->respondent_type]),
            ExamSyncStatus::Rejected => $this->backToTab()->withErrors(['survey' => $examSyncRequest->statusMessage()]),
            default => null,
        };
    }

    private function backToTab(): RedirectResponse
    {
        return redirect()->route('home', ['tab' => self::TAB]);
    }
}
