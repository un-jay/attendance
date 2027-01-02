# つむぎ - 勤怠管理アプリ

出勤・休憩・退勤を打刻し、働いた時間を1日ごとの帯で見られる勤怠管理アプリです。
プログラミングスクールの課題で作ったアプリを、要件は保ったまま、設計と画面から作り直しました。
Claude Codeを活用して開発しました。

[公開デモを開く](https://tsumugi-hc2c.onrender.com)(しばらくアクセスがないと停止するため、最初の表示に1分ほどかかることがあります)

「502 Bad Gateway」と表示されたときは、30秒ほど待ってから開き直してください。それでも表示されないときは、数分おいてからもう一度お試しください。

ログイン画面の「見本のアカウントで試す」から、パスワードを入力せずに試せます。

![月ごとの勤怠一覧。働いた時間と休憩を、1日ごとの帯で表示している](docs/images/monthly.png)

| 打刻 | 管理者が見る全員の1日 |
| --- | --- |
| ![出勤中の打刻画面](docs/images/punch.png) | ![日勤、午後からの勤務、夜勤が並ぶ管理者の画面](docs/images/admin.png) |

<img src="docs/images/phone.png" alt="スマートフォンの幅で表示した打刻画面と勤怠一覧" width="480">

## 主な機能

**一般ユーザー**

- 会員登録、ログイン、メール認証
- 出勤・休憩入・休憩戻・退勤の打刻(日をまたぐ勤務にも対応)
- 月ごとの勤怠一覧と、勤務日数・勤務時間・残業の合計
- 勤怠の修正申請と、申請一覧

**管理者**

- 専用のログイン画面
- 全員の1日分の勤怠、スタッフごとの月次勤怠
- CSV出力(Excelで開いても文字化けしない形式)
- 修正申請の承認、勤怠の直接の修正
- 退勤の押し忘れの一覧

PC、タブレット、スマートフォンの画面幅に対応しています。

## 使用技術

| 区分 | 技術 |
| --- | --- |
| 言語・フレームワーク | PHP 8.5、Laravel 13、Laravel Fortify |
| 画面 | Blade、CSS、JavaScript(時計の表示だけ) |
| データベース | 開発はMySQL 8.4、公開デモはSQLite |
| 環境 | Docker、GitHub Actions、Render |

## 作り直しで変えたこと

| 以前 | 今 |
| --- | --- |
| 端数が31分以上だと、勤務時間が1時間多く表示された | 分のまま計算し、表示のときだけ時間と分に分ける |
| URLの番号を変えると、ほかの人の勤怠を開けた | Policyで、本人と管理者だけに限る |
| 打刻の時刻と状態を、画面から送られた値で決めていた | サーバーの時刻と記録から決める |
| 同じ日に2回出勤できた | 1人1日1件をデータベースの制約で守る |
| 0時を過ぎると退勤できなかった | 出勤した日の勤務として、続けて打刻できる |
| 承認すると、休憩が置き換わらずに増えることがあった | 申請の内容で、休憩をまとめて置き換える |
| 一度承認された日は、もう申請できなかった | 何度でも申請でき、修正の記録が残る |

## 設計

### 打刻の流れ

状態の列は持たず、出勤・休憩・退勤の記録から今の状態を決めます。
記録と状態が食い違うことがなくなります。

```mermaid
stateDiagram-v2
    [*] --> 勤務外
    勤務外 --> 出勤中: 出勤
    出勤中 --> 休憩中: 休憩入
    休憩中 --> 出勤中: 休憩戻
    出勤中 --> 退勤済: 退勤
```

- 打刻は利用者の行をロックしてから状態を確かめるので、ボタンを同時に押しても二重に記録されません。
- 日付が変わり、出勤から16時間を過ぎても退勤がない勤務は「押し忘れ」として扱い、次の日の出勤を止めません。

### 修正の流れ

```mermaid
sequenceDiagram
    actor Staff as 一般ユーザー
    actor Admin as 管理者
    participant App as アプリ
    participant DB as データベース

    Staff->>App: 修正を申請
    App->>DB: 申請を「承認待ち」で保存(勤怠は変えない)
    Admin->>App: 今の記録と見比べて承認
    App->>DB: 勤怠と休憩を置き換え、申請を「承認済み」に(1つのトランザクション)
```

日をまたぐ勤務は、修正の画面で「翌日に退勤」を選びます。
選んでいないときに退勤が出勤より前なら、入力の誤りとして知らせます。

### ER図

```mermaid
erDiagram
    users ||--o{ attendances : ""
    attendances ||--o{ break_times : ""
    attendances ||--o{ correction_requests : ""
    correction_requests ||--o{ correction_breaks : ""
    users |o--o{ correction_requests : "承認"

    users {
        bigint id PK
        string name
        string email UK
        string role "staff / admin"
    }
    attendances {
        bigint id PK
        bigint user_id FK "work_dateと組で一意"
        date work_date
        datetime clock_in_at
        datetime clock_out_at "退勤前はnull"
    }
    break_times {
        bigint id PK
        bigint attendance_id FK
        datetime start_at
        datetime end_at "休憩中はnull"
    }
    correction_requests {
        bigint id PK
        bigint attendance_id FK
        string status "pending / approved"
        datetime clock_in_at
        datetime clock_out_at
        string reason
        bigint approved_by FK
        datetime approved_at
    }
    correction_breaks {
        bigint id PK
        bigint correction_request_id FK
        datetime start_at
        datetime end_at
    }
```

### フォルダの分け方

| 場所 | 役割 |
| --- | --- |
| `src/app/Services` | 打刻、修正と承認、月の集計 |
| `src/app/Support` | 時間の表示、入力の組み立て、帯の目盛り、CSV |
| `src/app/Policies` | 誰が何を見られるか、直せるか |
| `src/resources/views/components` | 帯、月の表、入力欄などの共通部品 |

## 手元で動かす

Dockerが必要です。

```sh
git clone https://github.com/un-jay/attendance.git
cd attendance
docker compose up -d --build
docker compose exec php composer install
docker compose exec php cp .env.example .env
docker compose exec php php artisan key:generate
docker compose exec php php artisan migrate --seed
```

- アプリ: http://localhost
- 送信されたメールの確認(Mailpit): http://localhost:8025

LinuxやWSLで利用者の番号が1000でないときは、`HOST_UID=$(id -u) docker compose up -d --build` で起動します。

### 見本のアカウント

パスワードはどれも `password` です。名前と勤怠は架空のものです。

| 役割 | メールアドレス | 状態 |
| --- | --- | --- |
| 一般 | before@example.com | 出勤前。承認待ちの申請が1件 |
| 一般 | working@example.com | 勤務中 |
| 一般 | finished@example.com | 退勤済み |
| 一般 | night@example.com | 日をまたぐ夜勤 |
| 一般 | afternoon@example.com | 午後からの勤務。退勤の押し忘れが1件 |
| 管理者 | admin@example.com | 管理者用の画面(`/admin/login`)から |

### テスト

```sh
docker compose exec php php artisan test
```

テストはメモリ上のSQLiteで動くので、手元のデータは変わりません。
GitHub Actionsでは、SQLiteとMySQLの両方でテストを動かし、公開用のコンテナと上の手順も確かめています。

## 公開デモ(Render)

`render.yaml` に設定をまとめています。RenderでNew > Blueprintからこのリポジトリを選ぶと公開でき、入力する値はありません。

- 大勢が同じアカウントを使うため、起動のたびに見本のデータへ戻します。登録や打刻の内容は残りません。
- 無料プランは、しばらくアクセスがないと停止します。その後の最初の表示には1分ほどかかることがあります。
- 停止しているときに開くと、起動中の画面ではなく「502 Bad Gateway」が表示されることがあります。このとき、アプリはまだ起動していません。
- メールは送りません。公開デモでは、会員登録のときのメール認証を省いています。
