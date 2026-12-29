<?php

namespace App\Http\Controllers;

use App\Services\TimeClock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PunchController extends Controller
{
    public function __construct(private readonly TimeClock $clock) {}

    public function clockIn(Request $request): RedirectResponse
    {
        $this->clock->clockIn($request->user());

        return back()->with('success', '出勤を記録しました。');
    }

    public function startBreak(Request $request): RedirectResponse
    {
        $this->clock->startBreak($request->user());

        return back()->with('success', '休憩に入りました。');
    }

    public function endBreak(Request $request): RedirectResponse
    {
        $this->clock->endBreak($request->user());

        return back()->with('success', '休憩から戻りました。');
    }

    public function clockOut(Request $request): RedirectResponse
    {
        $this->clock->clockOut($request->user());

        return back()->with('success', 'お疲れ様でした。');
    }
}
