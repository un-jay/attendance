<?php

namespace App\Http\Controllers;

use App\Http\Requests\CorrectionInputRequest;
use App\Models\Attendance;
use App\Models\CorrectionRequest;
use App\Services\AttendanceCorrection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CorrectionController extends Controller
{
    public function __construct(private readonly AttendanceCorrection $correction) {}

    /** 本人なら修正申請、管理者なら直接の修正 */
    public function store(CorrectionInputRequest $request, Attendance $attendance): RedirectResponse
    {
        if ($request->user()->isAdmin()) {
            $this->correction->updateByAdmin(
                $attendance, $request->shiftTimes(), $request->validated('reason'), $request->user()
            );

            return back()->with('success', '勤怠を修正しました。');
        }

        $this->correction->request($attendance, $request->shiftTimes(), $request->validated('reason'));

        return back()->with('success', '修正を申請しました。');
    }

    public function approve(Request $request, CorrectionRequest $correctionRequest): RedirectResponse
    {
        Gate::authorize('approve', $correctionRequest);
        $this->correction->approve($correctionRequest, $request->user());

        return back()->with('success', '申請を承認しました。');
    }
}
