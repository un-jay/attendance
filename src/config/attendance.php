<?php

return [
    // 1日の所定労働時間(分)。これを超えた分を残業として集計する
    'standard_minutes' => 480,

    // 出勤からこの時間を過ぎても退勤がない勤務は、押し忘れとして扱う
    'open_shift_hours' => 16,

    // 公開デモ。見本のアカウントをログイン画面に出し、登録時のメール認証を省く
    'demo' => (bool) env('DEMO_MODE', false),

    // 開発用のメール確認画面のURL
    'mail_inbox_url' => env('MAIL_INBOX_URL'),
];
