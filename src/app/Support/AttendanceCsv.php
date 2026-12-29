<?php

namespace App\Support;

use App\Models\User;
use App\Services\MonthlyAttendance;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceCsv
{
    public static function download(User $user, MonthlyAttendance $monthly): StreamedResponse
    {
        // ファイル名に使えない文字を除く
        $name = preg_replace('/[\s\/\\\\%:*?"<>|]+/u', '', $user->name);

        return response()->streamDownload(
            fn () => self::write($monthly),
            "勤怠_{$name}_{$monthly->month->format('Ym')}.csv",
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }

    private static function write(MonthlyAttendance $monthly): void
    {
        $out = fopen('php://output', 'w');
        // Excelで開いても文字化けしないよう、UTF-8の目印(BOM)を付ける
        fwrite($out, "\xEF\xBB\xBF");
        $row = fn (array $cells) => fputcsv($out, $cells, escape: '', eol: "\r\n");
        $row(['日付', '曜日', '出勤', '退勤', '休憩', '合計', '残業']);

        foreach ($monthly->days() as ['date' => $date, 'attendance' => $attendance]) {
            $minutes = $attendance?->workMinutes();
            $row([
                $date->format('Y/m/d'),
                $date->isoFormat('ddd'),
                $attendance?->clock_in_at->format('H:i') ?? '',
                $attendance?->clock_out_at ? $attendance->clockOutLabel() : '',
                $attendance ? Duration::format($attendance->breakMinutes()) : '',
                $minutes === null ? '' : Duration::format($minutes),
                $minutes === null ? '' : Duration::format($attendance->overtimeMinutes()),
            ]);
        }
        $row(['合計', '', '', '', '', Duration::format($monthly->workMinutes()), Duration::format($monthly->overtimeMinutes())]);
        fclose($out);
    }
}
