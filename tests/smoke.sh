#!/usr/bin/env bash
# 動いているアプリに実際にアクセスして、ログイン、打刻、権限を確かめる。使い方: tests/smoke.sh URL
set -euo pipefail

base="$1"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT

# 公開先と同じく、手前のプロキシがHTTPSを受けた形で送る
request() { curl -sS -H 'X-Forwarded-Proto: https' -H 'X-Forwarded-Host: demo.example.com' "$@"; }
# 公開用の設定ではCookieがHTTPS専用になるので、確認のためHTTPでも送れるようにする
plain_cookies() { sed -i -E 's/^(#HttpOnly_)?([^\t]+\t[^\t]+\t[^\t]+\t)TRUE/\1\2FALSE/' "$1"; }
token() { grep -o 'name="_token" value="[^"]*"' | head -1 | cut -d'"' -f4; }
expect() { grep -q "$2" "$1" || { echo "見つかりません: $2"; head -c 2000 "$1"; exit 1; }; }

login() { # 保存先 URL メール
    local jar="$work/$1.jar" csrf
    csrf="$(request -c "$jar" "$base$2" | token)"; plain_cookies "$jar"
    request -b "$jar" -c "$jar" -o /dev/null --data-urlencode "_token=$csrf" -d "email=$3&password=password" "$base$2"
    plain_cookies "$jar"
}

login staff /login before@example.com
request -b "$work/staff.jar" "$base/attendance" > "$work/page.html"
expect "$work/page.html" 勤務外
csrf="$(token < "$work/page.html")"

punch_together() { # 同じボタンを8回同時に押す
    for _ in 1 2 3 4 5 6 7 8; do
        request -b "$work/staff.jar" -o /dev/null -d "_token=$csrf" "$base/attendance/$1" &
    done
    wait
}
punch_together clock-in
punch_together break-start
request -b "$work/staff.jar" "$base/attendance" > "$work/page.html"
expect "$work/page.html" 休憩中
[ "$(grep -c '<span>出勤</span>' "$work/page.html")" = 1 ]
[ "$(grep -c '<span>休憩入</span>' "$work/page.html")" = 1 ]

[ "$(request -b "$work/staff.jar" -o /dev/null -w '%{http_code}' "$base/admin/attendance/list")" = 403 ]

login admin /admin/login admin@example.com
request -b "$work/admin.jar" "$base/admin/attendance/list" > "$work/page.html"
expect "$work/page.html" '青木 みのり'
expect "$work/page.html" '押し忘れが1件'

echo '確認できました'
