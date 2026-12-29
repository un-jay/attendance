<?php

namespace App\Http\Controllers;

use App\Enums\CorrectionStatus;
use App\Models\CorrectionRequest;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CorrectionRequestController extends Controller
{
    /** 一般ユーザーには自分の申請、管理者には全員の申請を見せる */
    public function index(Request $request): View
    {
        $status = CorrectionStatus::tryFrom((string) $request->string('status')) ?? CorrectionStatus::Pending;
        $user = $request->user();

        return view('corrections.index', [
            'status' => $status,
            'requests' => CorrectionRequest::with('attendance.user')
                ->where('status', $status)
                ->unless($user->isAdmin(), fn ($query) => $query->whereRelation('attendance', 'user_id', $user->id))
                ->latest('id')
                ->paginate(30)
                ->withQueryString(),
        ]);
    }

    public function show(CorrectionRequest $correctionRequest): View
    {
        return view('corrections.show', [
            'correction' => $correctionRequest->load(['breaks', 'attendance.user', 'attendance.breaks', 'approver']),
        ]);
    }
}
