# シフト・勤怠管理アプリ

[![CI](https://github.com/rintarouchida/shift-attendance-app/actions/workflows/ci.yml/badge.svg)](https://github.com/rintarouchida/shift-attendance-app/actions/workflows/ci.yml)

飲食店1店舗（スタッフ10〜20名）向けの、シフト作成と打刻をまとめて管理するWebアプリです。
LINEや紙でのシフト調整と、手書きやExcelでの勤怠集計をなくすことを目的にしています。

> [!NOTE]
> **開発中です。** 現在は、認証、スタッフの招待と管理、シフト希望の提出、シフトの作成と公開、店舗端末での打刻、打刻修正の申請と承認、監査ログの検索までできています。勤務時間の集計と帳票出力、デモ環境は、これから実装します。進み具合は[機能一覧](#機能一覧)をご覧ください。

## 解決したいこと

| 現場の困りごと | このアプリでの解決方法 |
| --- | --- |
| シフト希望がLINEや紙に散らばり、集めるのに手間がかかる | スタッフがスマホから週単位で提出し、締め切りで自動的にロックする |
| 人が足りない時間帯に、当日まで気づかない | 曜日と時間帯ごとの必要人数と比べ、不足をシフト作成中に警告する |
| タイムカードの転記や休憩の計算に時間がかかる | 店舗の端末で打刻し、休憩と深夜時間を自動で計算する |
| 打刻の修正が口頭で行われ、記録が残らない | 申請と承認の流れにし、変更前後の値を監査ログに残す |

## 機能一覧

✅ 実装済み　🚧 実装予定

| 分類 | 機能 | 状態 |
| --- | --- | --- |
| 認証 | ログイン、パスワードリセット | ✅ |
| 認証 | ログイン試行の回数制限、無効化したユーザーのログイン拒否 | ✅ |
| 認証 | 2段階認証（TOTP、任意設定） | ✅ |
| 基盤 | 全テーブルのマイグレーション、デモデータ、CI | ✅ |
| スタッフ | 招待メールでの登録、ロールごとの権限制御、時給履歴、無効化と取り消し | ✅ |
| シフト | 希望の提出、週ごとの締め切り、リマインドメール | ✅ |
| シフト | 必要人数の設定、週表示の作成ボード、人員不足の警告、公開と通知 | ✅ |
| シフト | 確定シフトの閲覧 | ✅ |
| 勤怠 | 打刻端末の登録、店舗端末での打刻（スタッフ番号とPIN） | ✅ |
| 勤怠 | 休憩の自動控除と深夜時間の計算、自分の勤怠履歴 | ✅ |
| 勤怠 | 打刻修正の申請と承認、メール通知 | ✅ |
| 画面 | 管理ダッシュボード（出勤者、未処理の申請、人員不足）、スタッフのマイページ | ✅ |
| 管理 | 監査ログの記録（シフト、打刻、時給、ロールの変更） | ✅ |
| 管理 | 監査ログの検索画面、ログの自動圧縮と削除 | ✅ |
| 集計 | 勤務時間と概算給与の集計、CSV・PDF・Excel出力 | 🚧 |
| 公開 | デモ環境 | 🚧 |

### ロール

| ロール | 主な役割 |
| --- | --- |
| オーナー | すべての操作。時給、店舗設定、監査ログはオーナーだけが扱う |
| 店長 | スタッフの招待、シフトの作成と公開、打刻修正の承認。時給と給与は見られない |
| スタッフ | シフト希望の提出、確定シフトの確認、打刻、打刻修正の申請 |

## 技術スタック

| 領域 | 技術 |
| --- | --- |
| バックエンド | PHP 8.2以上、Laravel 12、Laravel Fortify |
| フロントエンド | React、TypeScript、Inertia.js、Tailwind CSS、shadcn/ui |
| データベース | MySQL 8.4 |
| テスト | Pest |
| 静的解析・整形 | Larastan、Laravel Pint、ESLint、Prettier |
| CI | GitHub Actions（PHP 8.2 と 8.4 でテスト） |
| 開発環境 | Laravel Sail（Docker） |

## 設計で工夫した点

### 実装済み

- **月数百円の共用サーバーで動く構成**：小さな店舗でも維持費を抑えられるよう、Redisや常駐プロセスを使いません。セッション、キャッシュ、キューはすべてデータベースで扱います。
- **権限に関わる項目の保護**：ロール、スタッフ番号、PIN、有効・無効の状態は、フォームからの一括代入では変更できません。PINやパスワードのハッシュは画面に渡さず、テストでも確認しています。
- **招待制に合わせた認証**：自由な新規登録とアカウント削除の機能は外しています。退職者は削除せず無効化し、過去の勤怠を残します。
- **時給の履歴**：時給を適用開始日つきで保存し、昇給後も過去の勤務を当時の時給で計算できるデータ構造にしています。
- **いつ見ても自然なデモデータ**：日付を実行日から決めるため、どの曜日に作り直しても先週・今週・来週のデータが揃います。

- **安全な招待リンク**：署名付きURLに72時間の期限を付け、再送すると以前のリンクは無効になります。トークンはハッシュだけを保存し、送信待ちのメールも暗号化します。
- **漏れにくい監査ログ**：シフト、打刻、時給、ロールの変更をObserverで検知し、変更前後の値を自動で記録します。改ざんに気づけるよう、ファイルにも控えを残します。
- **見落としにくい人員不足の判定**：1時間のうち、もっとも人が少ない瞬間の人数で判定します。途中出勤や交代のすき間、日をまたぐ勤務も正しく数え、境界値をUnitテストで確認しています。
- **複数人でのシフト編集**：ほかの人が先に更新していた場合は、上書きせずに知らせます。変わったシフトだけを保存するので、監査ログと変更通知も実際の変更分だけになります。

- **二重打刻の防止**：トランザクション内で行をロックしてから判定し、同時に押されても出勤は1件だけにします。退勤を忘れた人も、16時間たてば次の出勤ができます。
- **登録した端末だけで打刻**：端末のトークンは、JavaScriptから読めないCookieに入れ、データベースにはハッシュだけを保存します。登録と同時にオーナーをログアウトし、店の端末にログインを残しません。
- **計算ロジックの分離**：休憩、深夜時間、概算給与の計算をServiceクラスにまとめ、境界値をUnitテストで確認しています。金額は整数で計算し、小数の誤差を防ぎます。
- **打刻修正の承認フロー**：自分の申請は自分で承認できません。管理者がオーナー1人だけの店では自己承認を認め、監査ログにそのことを残します。ほかの勤務と時間が重なる修正は、申請時と承認時の両方で弾きます。
- **ログの自動整理**：サーバーの設定に頼らず、アプリ側で古いログを圧縮、削除します。展開した内容が元と一致することを確かめてから、元のファイルを消します。

### これから実装するもの

- **サーバー側での情報制御**：勤怠集計でも、権限のない時給や金額は、画面で隠すのではなくサーバーから返しません。

## ER図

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
    users ||--o{ punch_terminals : registers
    shift_weeks ||--o{ shift_availabilities : contains
    shift_weeks ||--o{ shift_submissions : receives
    shift_weeks ||--o{ shifts : contains
    punch_terminals ||--o{ attendances : records
    attendances ||--o{ attendance_corrections : corrected_by
```

このほかに、店舗設定の `stores` と、必要人数の `staffing_requirements` があります。

## ローカルでの動かし方

必要なのはDockerだけです。PHPやNode.jsのインストールは要りません。

```bash
git clone https://github.com/rintarouchida/shift-attendance-app.git
cd shift-attendance-app
cp .env.example .env

# PHPの依存パッケージをインストール
docker run --rm -v "$(pwd):/app" -w /app composer:2 composer install --no-scripts

# コンテナを起動（初回はイメージの作成に数分かかります）
./vendor/bin/sail up -d

# 初期設定とデモデータの作成
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate:fresh --seed

# フロントエンドのビルド
./vendor/bin/sail npm ci
./vendor/bin/sail npm run build
```

http://localhost を開き、次のアカウントでログインできます。パスワードはすべて `password` です。

| ロール | メールアドレス |
| --- | --- |
| オーナー | `owner@example.com` |
| 店長 | `manager@example.com` |
| スタッフ | `staff@example.com` |

これらはローカルのデモデータ専用のアカウントです。

## テストと静的解析

```bash
./vendor/bin/sail pest                                # テスト
./vendor/bin/sail php ./vendor/bin/pint --test        # PHPの整形チェック
./vendor/bin/sail php ./vendor/bin/phpstan analyse    # PHPの静的解析
./vendor/bin/sail npm run lint:check                  # ESLint
./vendor/bin/sail npm run format:check                # Prettier
./vendor/bin/sail npm run types:check                 # TypeScriptの型チェック
```

同じチェックを、`main` へのpushとプルリクエストのたびにGitHub Actionsで実行しています。

## ドキュメント

画面一覧、権限表、計算ルールなどの詳しい仕様は [CLAUDE.md](CLAUDE.md) にまとめています。開発にはClaude Codeを使っており、このファイルが実装の前提資料を兼ねています。
