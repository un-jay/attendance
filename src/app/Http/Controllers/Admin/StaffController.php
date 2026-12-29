<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\MonthlyAttendance;
use App\Support\AttendanceCsv;
use App\Support\DateQuery;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StaffController extends Controller
{
    public function index(): View
    {
        return view('admin.staff.index', ['users' => User::staff()->orderBy('id')->paginate(50)]);
    }

    public function show(Request $request, User $user): View
    {
        abort_if($user->isAdmin(), 404);

        return view('admin.staff.show', [
            'user' => $user,
            'monthly' => MonthlyAttendance::for($user, DateQuery::month($request)),
        ]);
    }

    public function export(Request $request, User $user): StreamedResponse
    {
        abort_if($user->isAdmin(), 404);

        return AttendanceCsv::download($user, MonthlyAttendance::for($user, DateQuery::month($request)));
    }
}
