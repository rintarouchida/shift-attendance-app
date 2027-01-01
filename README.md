# シフト・勤怠管理アプリ

[![CI](https://github.com/rintarouchida/shift-attendance-app/actions/workflows/ci.yml/badge.svg)](https://github.com/rintarouchida/shift-attendance-app/actions/workflows/ci.yml)

飲食店1店舗（スタッフ10〜20名）向けの、シフト作成と打刻をまとめて管理するWebアプリです。
LINEや紙でのシフト調整と、手書きやExcelでの勤怠集計をなくすことを目的にしています。

> [!NOTE]
> **開発中です。** 現在は、認証、スタッフの招待と管理、シフト希望の提出、シフトの作成と公開、店舗端末での打刻、打刻修正の申請と承認、監査ログの検索、デモ環境の公開までできています。勤務時間の集計と帳票出力は、これから行います。進み具合は[機能一覧](#機能一覧)をご覧ください。

## デモ

**https://r-uchida-works.sakura.ne.jp/shift-attendance**

ログイン画面のボタンから、オーナー、店長、スタッフの3つの役割で試せます。データはすべて架空のもので、毎日午前4時に初期状態へ戻ります。メールは実際には送らず、「送信メール（お試し版）」の画面で読めます（届くまで最大5分ほどかかります）。

## 画面

| シフト作成（人員不足を赤で警告） | 管理ダッシュボード |
| --- | --- |
| ![シフト作成ボード](docs/images/shift-board.png) | ![管理ダッシュボード](docs/images/dashboard.png) |

| 店舗端末での打刻 | スタッフのマイページ |
| --- | --- |
| ![打刻画面](docs/images/punch.png) | <img src="docs/images/my-page.png" alt="マイページ" width="260"> |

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
| 公開 | デモ用の機能（デモアカウント、日次リセット、メールの画面確認） | ✅ |
| 公開 | デモ環境の公開 | ✅ |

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

- **安心して公開できるデモ環境**：メールは設定にかかわらず外へ送らず、画面で内容を確認できます。ほかの人が使えなくなる変更は止め、データは毎日深夜に作り直します。デモ用の設定でなければ、データを消すコマンドは動きません。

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

## 画面遷移図

```mermaid
flowchart LR
    invite[招待メール] --> register[本登録] --> login
    login[ログイン] -->|スタッフ| mypage[マイページ]
    login -->|オーナー・店長| dashboard[管理ダッシュボード]

    subgraph common[全員]
        shifts[確定シフト]
        attendances[自分の勤怠] --> request[打刻修正の申請]
        settings[設定]
    end

    subgraph staff[スタッフ]
        mypage --> availability[シフト希望の提出]
    end

    subgraph admin[オーナー・店長]
        dashboard --> board[シフト作成]
        dashboard --> review[打刻修正の承認]
        dashboard --> deadline[希望の締め切り]
        dashboard --> requirement[必要人数]
        dashboard --> members[スタッフ一覧・招待]
    end

    subgraph owner[オーナーのみ]
        members --> detail[スタッフ詳細・時給]
        dashboard --> terminal[打刻端末の登録]
        dashboard --> audit[監査ログ]
    end

    mypage --> common
    dashboard --> common
    terminal -->|登録した端末| punch[打刻画面]
```

打刻画面は、登録した店舗端末でだけ、ログインせずに開けます。

## ローカルでの動かし方

必要なのはDockerだけです。PHPやNode.jsのインストールは要りません。

```bash
git clone https://github.com/rintarouchida/shift-attendance-app.git
cd shift-attendance-app
cp .env.example .env

# PHPの依存パッケージをインストール
docker run --rm -v "$(pwd):/app" -w /app composer:2 composer install --no-scripts

# コンテナを起動（初回はイメージの作成に数分かかります）
./vendor/bin/sail up -d --wait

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

これらはデモデータ専用のアカウントです。

### デモ環境として動かす

`.env` の `APP_DEMO` を `true` にすると、公開用のデモ環境と同じ動作になります。ログイン画面のボタンだけでログインでき、送信されたメールも画面で読めます。

### 動作確認の手順

主な機能を、1つの流れで確認できます。先に `.env` の `APP_DEMO` を `true` にして、データを初期状態に戻してください。

```bash
./vendor/bin/sail artisan demo:reset   # データをすべて消して、初期状態へ戻す
```

| | ログインする役割 | 操作 | 確認できること |
| --- | --- | --- | --- |
| 1 | スタッフ | 「シフト希望」で来週を開き、時間帯を変えて「提出する」を押す | 締め切り前なら何度でも出し直せる |
| 2 | 店長 | 「シフト作成」で来週を開き、マスを押して時刻を入力する | 提出された希望が背景に出る。人が足りない時間帯は赤くなる |
| 3 | 店長 | 「公開する」を押し、下のコマンドでメールを処理して「送信メール（お試し版）」を開く | シフトに入れた人へ通知が届く |
| 4 | オーナー | 「出退勤の端末」で名前を付けて登録し、スタッフ番号 `2001`、PIN `1234` で「出勤」を押す（出勤中と表示されたら「退勤」） | 登録した端末だけで打刻でき、二重の出勤は弾かれる |
| 5 | スタッフ | 「自分の出退勤」で2件目以降の「修正を申請」を押し、時刻と理由を入れて申請する（1件目はデモデータで申請中） | 承認されるまで勤怠は変わらない |
| 6 | 店長 | 「修正申請の確認」で「承認する」を押す | 申請した時刻が勤怠に反映される |
| 7 | オーナー | 「操作の記録」を開く | だれが何をどう変えたかが残る |

4のあとは打刻画面に切り替わり、ログアウトします。続けるときは http://localhost/login を開いてください。

本番ではcronが動かす処理を、手元では次のコマンドで実行します。

```bash
./vendor/bin/sail artisan queue:work --stop-when-empty   # 送信待ちのメールを処理する
./vendor/bin/sail artisan shifts:remind                  # 締め切り前日のリマインドを送る
./vendor/bin/sail artisan logs:archive                   # 古いログを圧縮、削除する
```

`APP_DEMO` が `false` のときは、メールの内容は `storage/logs` のログに出ます。デモデータの日付は作成した日が基準なので、日がたったら作り直してください。

すべての主要機能を確認するときは、[手動の動作確認チェックリスト](docs/manual-test.md) を使ってください。テストデータの作り方も載せています。

## デプロイ

共用サーバー（さくらのレンタルサーバ）で動かしています。サーバーにComposerとNode.jsがないため、手元のDockerでビルドしてから送ります。送るのはコミット済みの内容だけです。

```bash
./scripts/deploy.sh --build-only   # ビルドだけを確認する
./scripts/deploy.sh                # ビルド、転送、マイグレーションまで行う
```

接続先は `.env.deploy` に書きます（書き方は `scripts/deploy.sh` の先頭）。サーバーの `.env` は `.env.production.example` を元に作ります。アプリ本体は公開フォルダの外に置き、`public` の中身だけをサブフォルダ（`/shift-attendance`）で公開します。

定期処理とメールの送信は、サーバーのcronから5分ごとに次の2つを実行します。

```bash
cd ~/apps/shift-attendance && /usr/local/php/8.3/bin/php artisan schedule:run > /dev/null 2>&1
cd ~/apps/shift-attendance && /usr/local/php/8.3/bin/php artisan queue:work --stop-when-empty > /dev/null 2>&1
```

## テストと静的解析

```bash
./vendor/bin/sail pest                                # テスト
./vendor/bin/sail php -d pcov.enabled=1 ./vendor/bin/pest --coverage  # カバレッジ
./vendor/bin/sail php ./vendor/bin/pint --test        # PHPの整形チェック
./vendor/bin/sail php ./vendor/bin/phpstan analyse    # PHPの静的解析
./vendor/bin/sail npm run lint:check                  # ESLint
./vendor/bin/sail npm run format:check                # Prettier
./vendor/bin/sail npm run types:check                 # TypeScriptの型チェック
```

テストのカバレッジは95.6%です（2026年12月23日時点、`app` の行単位）。90%を下回ると、CIが失敗します。

同じチェックを、`main` へのpushとプルリクエストのたびにGitHub Actionsで実行しています。

## ドキュメント

画面一覧、権限表、計算ルールなどの詳しい仕様は [CLAUDE.md](CLAUDE.md) にまとめています。開発にはClaude Codeを使っており、このファイルが実装の前提資料を兼ねています。
