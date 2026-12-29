<?php

namespace App\Http\Controllers;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\RedirectResponse;

/** 公開デモを、最初の見本のデータに戻す */
class DemoController extends Controller
{
    public function reset(DatabaseSeeder $seeder): RedirectResponse
    {
        abort_unless(config('attendance.demo'), 404);
        $seeder->run();

        return back()->with('success', '見本のデータを最初の状態に戻しました。');
    }
}
