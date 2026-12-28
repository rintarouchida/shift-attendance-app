<?php

namespace App\Http\Controllers;

use App\Enums\CorrectionStatus;
use App\Models\AttendanceCorrection;
use App\Services\CorrectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** 管理者による打刻修正の承認と却下。 */
class CorrectionReviewController extends Controller
{
    private const HISTORY_LIMIT = 20;

    public function __construct(private CorrectionService $service) {}

    public function index(Request $request): Response
    {
        Gate::authorize('reviewAny', AttendanceCorrection::class);
        $query = fn () => AttendanceCorrection::with(['user', 'reviewer', 'attendance']);

        return Inertia::render('correction-reviews/index', [
            'pending' => $query()->where('status', CorrectionStatus::Pending)->oldest('id')->get()
                ->map(fn (AttendanceCorrection $correction): array => [
                    ...$this->row($correction),
                    'can_review' => $request->user()->can('review', $correction),
                ]),
            'reviewed' => $query()->where('status', '!=', CorrectionStatus::Pending)->latest('reviewed_at')->limit(self::HISTORY_LIMIT)->get()
                ->map(fn (AttendanceCorrection $correction): array => $this->row($correction)),
        ]);
    }

    public function approve(Request $request, AttendanceCorrection $correction): RedirectResponse
    {
        Gate::authorize('review', $correction);
        $this->service->approve($correction, $request->user());

        return to_route('correction-reviews.index')->with('message', '申請を承認し、出退勤の記録を直しました。');
    }

    public function reject(Request $request, AttendanceCorrection $correction): RedirectResponse
    {
        Gate::authorize('review', $correction);
        $this->service->reject($correction, $request->user());

        return to_route('correction-reviews.index')->with('message', '申請を却下しました。');
    }

    /** @return array<string, mixed> */
    private function row(AttendanceCorrection $correction): array
    {
        return [
            ...$correction->summary(),
            'applicant' => $correction->user->name,
            'reviewer' => $correction->reviewer?->name,
        ];
    }
}
