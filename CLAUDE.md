# CLAUDE.md — シフト・勤怠管理アプリ

このファイルはClaude Codeが最初に読む前提資料です。実装はこの内容に従ってください。ここに書かれていない仕様を勝手に足さず、判断が必要なときは実装前に確認してください。

---

## 1. プロジェクト概要

- 飲食店1店舗（スタッフ10〜20名）向けの、シフト作成と店舗端末での打刻を管理するWebアプリ
- 目的：LINEや紙でのシフト調整と、手書き・Excelでの勤怠集計をなくす
- 提供形態：1社に1環境を導入する受託納品型。**マルチテナントにしない。店舗は1つだけ**
- 用途：中小企業・個人事業主からの受託開発につなげるポートフォリオ。デモ環境を公開する
- 開発期間：1週間でMVPを作り、そのあと手動の動作確認とデモ環境の公開を行う

## 2. 技術スタック

| 領域 | 採用技術 |
| --- | --- |
| バックエンド | Laravel 12（PHP 8.2以上） |
| フロントエンド | Inertia.js + React + TypeScript |
| UI | Tailwind CSS、shadcn/ui |
| 雛形 | Laravel公式のReactスターターキット |
| 2段階認証 | Laravel Fortify（TOTP）※MVP直後 |
| DB | MySQL 8系 |
| PDF出力 | barryvdh/laravel-dompdf（日本語フォントを同梱）※MVP直後 |
| Excel出力 | maatwebsite/excel ※MVP直後 |
| テスト | Pest（Feature / Unit） |
| 静的解析・整形 | Larastan、Laravel Pint、ESLint、Prettier |
| CI | GitHub Actions |
| 開発環境 | Laravel Sail（Docker） |

## 3. 実行環境の制約（必ず守る）

本番は**月数百円の共用レンタルサーバー**で動かす。次のものは使わないこと。

- Redis、Memcached → キャッシュ・セッション・キューは **database ドライバ**
- 常駐プロセス（Horizon、Supervisor、`queue:work` の常駐）
- WebSocket（Reverb、Pusher など）
- サーバー上での Node.js 実行 → `npm run build` はローカルかCIで行い、ビルド成果物だけをアップロードする
- OSの logrotate → ログローテーションはアプリ側で行う（12.2）

定期処理はすべて cron から5分ごとに `php artisan schedule:run` を呼ぶ形にする。キューは cron で5分ごとに `php artisan queue:work --stop-when-empty` を実行して処理する。契約したさくらのレンタルサーバでは毎分の cron を登録できないため、スケジュールの時刻は5分単位にする。

日時はすべて `Asia/Tokyo` で扱う（`config/app.php` の timezone）。

## 4. よく使うコマンド

```bash
./vendor/bin/sail up -d
./vendor/bin/sail artisan migrate:fresh --seed
./vendor/bin/sail npm run dev
./vendor/bin/sail pest
./vendor/bin/sail php ./vendor/bin/pint
./vendor/bin/sail php ./vendor/bin/phpstan analyse
./vendor/bin/sail npm run lint
./vendor/bin/sail npm run build
```

## 5. 実装の約束事

- 認可は **Policy と Gate** で行う。コントローラで権限を直書きしない
- 他人の時給・勤怠は、権限がなければ**サーバー側で返さない**（フロントで隠すだけにしない）
- 計算ロジック（休憩控除、深夜割増、概算給与、人員不足の判定）は **Service クラス**に切り出し、境界値を Unit テストで網羅する
- バリデーションは FormRequest にまとめる
- ロールや状態は PHP の Enum で定義する
- 監査ログの対象となる変更（12.1）は、必ず監査ログを書く処理を通す（Observer か専用サービス）
- メール送信はすべてキュー経由（`ShouldQueue`）
- 1機能ごとに Feature テストを書き、CI（Pint、Larastan、ESLint、Pest、build）が通る状態でコミットする
- フロントの型は TypeScript で定義し、Inertia の props にも型を付ける

## 6. スコープ

| 区分 | 機能 |
| --- | --- |
| MVP | ログイン、招待メールでのスタッフ登録、3ロールの権限制御 |
| MVP | 週単位のシフト希望提出（出勤可能日時のみ）、週ごとの締め切り |
| MVP | シフト作成・公開、曜日×時間帯の必要人数設定と人員不足警告 |
| MVP | 店舗端末での打刻、休憩の自動控除、打刻修正の申請・承認 |
| MVP | 監査ログ、ログローテーション |
| MVP | デモ環境 |
| MVP直後 | 勤務時間・概算給与の集計（深夜割増あり）、締め日設定 |
| MVP直後 | CSV・PDF・Excel出力 |
| MVP直後 | 2段階認証（任意設定） |
| v2 | スタッフ同士のシフト交代申請と管理者承認 |
| v2 | PWA化、LINE通知 |

**対象外**：複数店舗管理、マルチテナント、シフトの自動作成、残業割増の計算、給与ソフト連携。

## 7. ロールと権限

ロールは `owner`（オーナー）・`manager`（店長）・`staff`（スタッフ）の3つ。店長は時給・給与・店舗設定に触れない。

| 操作 | owner | manager | staff |
| --- | --- | --- | --- |
| スタッフの招待・無効化 | ○ | ○ | × |
| ロールの変更 | ○ | × | × |
| 時給の設定・閲覧 | ○ | × | 自分の分のみ閲覧 |
| 店舗設定（締め日、打刻端末） | ○ | × | × |
| 必要人数の設定 | ○ | ○ | × |
| シフト希望の締め切り設定 | ○ | ○ | × |
| シフト希望の提出 | × | × | ○ |
| シフトの作成・公開 | ○ | ○ | × |
| 確定シフトの閲覧 | 全員分 | 全員分 | 全員分（自分を強調表示） |
| 打刻 | ○ | ○ | ○ |
| 打刻修正の申請 | ○ | ○ | ○ |
| 打刻修正の承認 | ○ | ○ | × |
| 勤務時間の集計の閲覧 | 全員分 | 全員分（金額は非表示） | 自分の分のみ |
| 概算給与の閲覧・帳票出力 | ○ | × | 自分の分のみ |
| 監査ログの閲覧 | ○ | × | × |

- 自分の打刻修正申請は自分では承認できず、別の管理者が承認する
- 例外：管理者がオーナー1人だけの場合は自己承認を許可し、監査ログに自己承認と明示する（仮決定）

## 8. 機能要件

### 8.1 認証・アカウント
- メールアドレスとパスワードでログイン（必須）
- パスワードリセットはメールで行う
- ログイン試行は回数制限をかける（5回失敗で一定時間ロック）
- 2段階認証（TOTP）は各ユーザーが任意で有効化。オーナーには有効化を推奨表示（MVP直後）

### 8.2 スタッフ管理
- owner・manager がメールアドレスとロールを指定して招待メールを送る
- 招待リンクは署名付きURL、有効期限72時間。期限切れなら再送できる
- 招待されたユーザーはリンクから氏名とパスワードを設定して本登録する
- 本登録時にスタッフ番号と打刻用の4桁PINを発行する（PINは本人が変更できる）
- 退職者は削除せず無効化する（`is_active = false`）。過去の勤怠は残す

### 8.3 シフト希望の提出
- 提出単位は1週間（月曜始まり）
- 管理者が対象週ごとに締め切り日時を設定する（例：前週の水曜23:59）
- スタッフは**出勤可能な日と時間帯だけ**を入力する。1日に複数の時間帯を登録できる
- 締め切りまでは何度でも修正でき、締め切り後はロックされる
- 締め切りの前日に、未提出者へリマインドメールを送る

### 8.4 シフト作成・公開
- 管理者は週表示のボードで、スタッフごとに勤務の開始・終了時刻を**時間入力**してシフトを組む（パターン選択は使わない）
- ボード上に各スタッフの提出済み希望を背景表示する。希望の外に入れたら注意を表示する
- 曜日×時間帯（1時間単位）ごとに必要人数を設定しておく
- 配置人数が必要人数を下回る時間帯を赤で警告し、不足時間の合計を表示する
- 下書き保存と公開を分ける。公開時に対象スタッフへメール通知する
- 公開後に修正した場合は、影響するスタッフへ変更通知を送る
- ドラッグ操作は必須ではない。時間がなければセルをクリックして時刻を入力する形でよい

### 8.5 打刻（店舗端末）
- 店舗に置いたタブレットなどを、owner が「打刻端末」として登録する。登録した端末だけが打刻画面を開ける
- 端末の識別は長期間有効な HttpOnly Cookie のトークンで行い、DBにはハッシュだけを保存する。owner はいつでも端末を無効化できる
- 打刻画面ではスタッフ番号とPINを入力し、「出勤」「退勤」を押す
- PINを5回間違えたら、そのスタッフ番号を5分間ロックする
- 打刻時刻は**サーバー時刻**で記録する（端末の時計は使わない）
- 二重打刻（出勤中の再出勤、未出勤での退勤）は弾き、画面で知らせる。`clock_out_at IS NULL` の行をトランザクション内でロックして防ぐ
- 休憩は打刻しない。勤務時間から自動で差し引く（9章）

### 8.6 打刻修正の申請・承認
- 打刻忘れや誤りがあれば、本人がスマホから修正内容と理由を申請する（打刻自体がない場合も申請できる）
- 管理者は申請一覧で承認または却下する。結果は申請者へメール通知する
- 承認された時刻で勤怠を確定する。元の打刻は監査ログに残す

### 8.7 集計（MVP直後）
- 締め日で区切った期間ごとに、スタッフ別の勤務時間・深夜時間・概算給与を表示する
- 締め日の初期値は末締め。店舗設定から変更できる

### 8.8 帳票出力（MVP直後）
- 集計結果を CSV・PDF・Excel（.xlsx）で出力する
- CSV は Excel で文字化けしないよう BOM 付き UTF-8 にする
- 概算給与は目安であり正式な給与計算には使わない旨を画面と帳票に明記する

### 8.9 通知
- 通知はすべてメール（キュー経由）
- 対象：シフト公開、シフト変更、締め切りリマインド、打刻修正の申請と結果

## 9. 計算ルール

| 項目 | ルール |
| --- | --- |
| 時刻の単位 | 1分単位。秒は切り捨て、丸め処理はしない |
| 休憩の自動控除 | 拘束時間が6時間を**超えたら**45分、8時間を**超えたら**60分を差し引く。6時間以下は控除なし |
| 深夜時間帯 | 22:00〜翌5:00（固定） |
| 深夜割増 | 深夜時間帯の勤務分に時給の25%を上乗せする |
| 休憩と深夜の関係 | 控除する休憩は深夜以外の時間帯から先に引く。深夜以外が足りないときだけ深夜から引く |
| 日をまたぐ勤務 | 出勤した日の勤務として扱う（`work_date` = 出勤日） |
| 概算給与 | 時給 × 通常勤務分 ÷ 60 + 時給 × 1.25 × 深夜勤務分 ÷ 60。集計期間のスタッフ合計で1円未満を四捨五入 |
| 時給の履歴 | 時給は適用開始日つきで保存し、勤務日時点の時給で計算する |
| 締め日 | 初期値は末締め（`closing_day = null`）。1〜28日を指定できる（例：15日締めなら16日〜翌月15日） |
| 締め日の変更 | 次の期間から反映する。確定済みの期間は再計算しない |

**計算例（Unit テストに必ず入れる）**：時給1,200円、18:00〜翌1:00（拘束7時間）
- 通常 18:00〜22:00 = 4時間、深夜 22:00〜1:00 = 3時間
- 休憩45分を通常から引く → 通常3時間15分、深夜3時間
- 概算給与 = 1,200 × 3.25 + 1,500 × 3 = **8,400円**

**境界値テストの例**：拘束ちょうど6時間（控除なし）、6時間1分（45分控除）、ちょうど8時間（45分控除）、8時間1分（60分控除）、全時間が深夜帯の勤務、5:00をまたぐ勤務、月末をまたぐ勤務と締め日。

## 10. データモデル

| テーブル | 役割 | 主なカラム |
| --- | --- | --- |
| stores | 店舗設定（1行のみ） | name, closing_day（null＝末締め） |
| users | ユーザー全般 | name, email, password, role（owner / manager / staff）, staff_code, pin_hash, is_active, two_factor_secret, two_factor_confirmed_at |
| invitations | 招待 | email, role, token_hash, invited_by, expires_at, accepted_at |
| hourly_wages | 時給の履歴 | user_id, amount, effective_from |
| staffing_requirements | 必要人数 | day_of_week（0〜6）, hour（0〜23）, required_count |
| shift_weeks | シフトの対象週 | week_start_date, submission_deadline_at, status（draft / published）, published_at |
| shift_availabilities | 出勤可能な希望 | shift_week_id, user_id, start_at, end_at |
| shift_submissions | 希望の提出記録（「出勤できる日なし」と未提出を区別する） | shift_week_id, user_id, submitted_at |
| shifts | 確定シフト | shift_week_id, user_id, start_at, end_at |
| punch_terminals | 打刻端末 | name, token_hash, registered_by, last_used_at, revoked_at |
| attendances | 打刻実績 | user_id, work_date, clock_in_at, clock_out_at, punch_terminal_id |
| attendance_corrections | 打刻修正申請 | attendance_id（打刻忘れは null）, user_id, requested_clock_in_at, requested_clock_out_at, reason, status（pending / approved / rejected）, reviewed_by, reviewed_at |
| audit_logs | 監査ログ | actor_id, action, auditable_type, auditable_id, before（JSON）, after（JSON）, ip_address, created_at |
| demo_mails | デモ環境でだけ使う、送信したことにしたメール | recipients, subject, html |

Laravel 標準の `sessions`、`jobs`、`failed_jobs`、`password_reset_tokens`、`cache` も使う。

**インデックス**：`shifts(shift_week_id, user_id)`、`attendances(user_id, work_date)`、`attendance_corrections(status)`、`audit_logs(auditable_type, auditable_id)`、`shift_weeks(week_start_date)` はユニーク。

```mermaid
erDiagram
    users ||--o{ hourly_wages : has
    users ||--o{ invitations : sends
    users ||--o{ shift_availabilities : submits
    users ||--o{ shift_submissions : submits
    users ||--o{ shifts : assigned
    users ||--o{ attendances : punches
    users ||--o{ attendance_corrections : requests
    users ||--o{ audit_logs : acts
    shift_weeks ||--o{ shift_availabilities : contains
    shift_weeks ||--o{ shift_submissions : receives
    shift_weeks ||--o{ shifts : contains
    punch_terminals ||--o{ attendances : records
    attendances ||--o{ attendance_corrections : corrected_by
```

## 11. 画面一覧

| No | 画面 | 利用者 | 端末 | 時期 |
| --- | --- | --- | --- | --- |
| 1 | ログイン | 全員 | 共通 | MVP |
| 2 | パスワードリセット | 全員 | 共通 | MVP |
| 3 | 招待からの本登録 | manager・staff | スマホ | MVP |
| 4 | マイページ（今週のシフト、申請状況） | staff | スマホ | MVP |
| 5 | シフト希望の提出 | staff | スマホ | MVP |
| 6 | 確定シフトの閲覧 | 全員 | スマホ・PC | MVP |
| 7 | 打刻修正の申請 | 全員 | スマホ | MVP |
| 8 | 自分の勤怠履歴 | 全員 | スマホ | MVP |
| 9 | 管理ダッシュボード（本日の出勤者、未処理の申請、人員不足） | owner・manager | PC | MVP |
| 10 | スタッフ一覧・招待 | owner・manager | PC | MVP |
| 11 | スタッフ詳細（ロール、時給履歴） | owner | PC | MVP |
| 12 | 必要人数の設定 | owner・manager | PC | MVP |
| 13 | 締め切りの設定（週ごと） | owner・manager | PC | MVP |
| 14 | シフト作成ボード（週表示、不足警告） | owner・manager | PC | MVP |
| 15 | 打刻修正申請の承認 | owner・manager | PC | MVP |
| 16 | 打刻端末（スタッフ番号＋PIN、出勤・退勤） | 全員 | 店舗タブレット | MVP |
| 17 | 店舗設定（締め日、打刻端末の登録） | owner | PC | MVP |
| 18 | 監査ログ | owner | PC | MVP |
| 19 | 勤怠集計・帳票出力 | owner（manager は時間のみ） | PC | MVP直後 |
| 20 | アカウント設定（2段階認証） | 全員 | 共通 | MVP直後 |

レイアウトの基準：staff 向けはスマホ（幅375px前後）、管理者向けはPC（幅1280px以上、シフト作成ボードはPC専用）、打刻画面はタブレット横向き（大きなボタンとテンキー）。

## 12. 非機能要件

### 12.1 ログと監査
- 監査ログの記録対象：シフト・打刻・時給・ロールの作成／変更／削除、打刻修正の承認・却下
- 記録項目：操作者、日時、対象、変更前と変更後の値、IPアドレス
- DB の `audit_logs` はローテーションせず保持する。owner が画面で絞り込み検索できる
- アプリのログは `daily` チャンネル（`laravel-YYYY-MM-DD.log`）に出す
- 監査用のファイルログを別チャンネル `audit`（daily）にも出す（改ざん検知用の控え）

### 12.2 ログローテーション（アプリ側で実装）
- 自作の Artisan コマンド `logs:archive` を作り、スケジューラで毎日深夜に実行する
- `storage/logs` 内で作成から1か月を過ぎた `.log` を gzip 圧縮して `.log.gz` にし、元ファイルを削除する
- `daily` チャンネルの自動削除（`days` 設定）は無効にし、削除は `logs:archive` だけが行う
- gz の保管期間は12か月で削除（仮決定）
- このコマンドにも Feature テストを書く（日付を固定してファイルの圧縮・削除を確認）

### 12.3 セキュリティ
- HTTPS 必須。セッション Cookie は `Secure` と `HttpOnly`
- PIN と端末トークンはハッシュ化して保存する
- 管理画面の全操作を Policy で認可する

### 12.4 デモ環境
- owner・manager・staff のデモアカウントをログイン画面に表示する
- 毎日深夜にデータを初期状態へ戻す（`migrate:fresh --seed` をスケジューラから実行。`APP_DEMO=true` のときだけ動く）
- デモ環境ではメールを実際には送らず、送信内容を画面で確認できるようにする
- デモ環境ではパスワード変更・2段階認証の有効化・デモアカウントの削除を禁止する
- シーダーは1週間分の希望・シフト・打刻・修正申請を含め、人員不足警告が見える状態にする

## 13. 実装順序（9日間）

各 Day の終わりに CI が通っていること。

- [ ] **Day 1**：Sail とスターターキットで環境構築、マイグレーション、シーダー、CI の雛形 → ログインでき、CI が緑
- [ ] **Day 2**：3ロールの Policy、招待メール、スタッフ管理、監査ログの仕組み → 招待から本登録まで通る
- [ ] **Day 3**：シフト希望の提出、週ごとの締め切り設定、締め切りリマインド → 希望が締め切りでロックされる
- [ ] **Day 4**：必要人数の設定、シフト作成ボード、不足警告、公開と通知 → 公開したシフトを staff が見られる
- [ ] **Day 5**：打刻端末の登録、打刻画面、休憩控除と深夜計算の Service と Unit テスト → 端末から出退勤できる
- [ ] **Day 6**：打刻修正の申請・承認、管理ダッシュボード、ログの日次分割と `logs:archive` → 修正が承認で勤怠に反映される
- [ ] **Day 7**：デモ環境の機能（デモアカウント、日次リセット、メールの画面確認）、README・ER図・画面遷移図、仕上げ → ローカルでデモ環境が一通り動く
- [ ] **Day 8**：手動の動作確認用チェックリスト（`docs/manual-test.md`）の作成と、見つかった不具合の修正 → 主要機能を手順どおりに一通り確認できる
- [ ] **Day 9**：共用サーバーの契約とデプロイ（HTTPS、cron、本番用の `.env`）、README へのデモURL追記、リポジトリの公開 → デモURLを公開できる

余裕があれば Day 9 後半で集計と CSV 出力に着手する。PDF・Excel・2段階認証は翌週。

## 14. 公開する成果物

- [ ] GitHub リポジトリ（公開）
- [ ] README：概要、デモURLとデモアカウント、機能一覧、技術スタック、設計で工夫した点
- [ ] ER図（10章の Mermaid を README に埋め込む）
- [ ] 画面遷移図
- [ ] テストコードとカバレッジの表示
- [ ] GitHub Actions の CI とバッジ表示
- [ ] デモ環境

## 15. 未決事項（仮の前提で進める）

- [ ] TypeScript を使うか → 仮：使う
- [ ] 管理者が owner 1人だけの場合の自己承認 → 仮：許可し、監査ログに明示
- [ ] gz 化したログの保管期間 → 仮：12か月で削除
- [ ] 打刻端末での本人確認方式 → 仮：スタッフ番号＋PIN（他の案：QRカード、名前一覧から選んでPIN）
- [x] 共用サーバーの契約先 → さくらのレンタルサーバ（スタンダード）。PHP 8.3、MySQL 8.0、SSH あり。cron は5分間隔
- [ ] 残業割増（1日8時間超）を将来含めるか → 仮：今回は対象外
