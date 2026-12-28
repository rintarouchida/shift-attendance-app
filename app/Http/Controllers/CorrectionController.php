<?php

namespace App\Http\Controllers;

use App\Http\Requests\Attendances\StoreCorrectionRequest;
use App\Models\AttendanceCorrection;
use App\Services\CorrectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** 自分の打刻修正の申請。ログインしている本人の記録だけを扱う。 */
class CorrectionController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('corrections/index', [
            'corrections' => $request->user()->attendanceCorrections()->with('attendance')->latest('id')->limit(50)->get()
                ->map(fn (AttendanceCorrection $correction): array => $correction->summary()),
        ]);
    }

    public function create(Request $request): Response
    {
        $attendance = $request->filled('attendance')
            ? $request->user()->attendances()->findOrFail($request->integer('attendance'))
            : null;

        return Inertia::render('corrections/create', [
            'attendance' => $attendance === null ? null : [
                'id' => $attendance->id,
                'date' => $attendance->clock_in_at->toDateString(),
                'start' => $attendance->clock_in_at->format('H:i'),
                'end' => $attendance->clock_out_at?->format('H:i'),
            ],
            'today' => today()->toDateString(),
        ]);
    }

    public function store(StoreCorrectionRequest $request, CorrectionService $service): RedirectResponse
    {
        $service->request(
            $request->user(),
            $request->attendance(),
            $request->clockIn(),
            $request->clockOut(),
            $request->string('reason')->toString(),
        );

        return to_route('corrections.index')->with('message', '出退勤の修正を申請しました。結果はメールで届きます。');
    }
}
