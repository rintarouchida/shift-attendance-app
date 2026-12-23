<?php

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-23 03:00'));
    // 手元のログに触れないよう、一時的な場所で動かす
    $this->storage = sys_get_temp_dir().'/logs-archive-'.Str::random(8);
    File::makeDirectory($this->storage.'/logs', recursive: true);
    $this->app->useStoragePath($this->storage);
});

afterEach(fn () => File::deleteDirectory($this->storage));

function logFile(string $name, string $content = 'x', ?string $modified = null): string
{
    $path = storage_path('logs/'.$name);
    File::put($path, $content);
    touch($path, CarbonImmutable::parse($modified ?? 'now')->getTimestamp());

    return $path;
}

function logFiles(): array
{
    return array_map(basename(...), File::glob(storage_path('logs/*')));
}

test('1か月を過ぎたログだけを圧縮し、元のファイルを消す', function () {
    $content = str_repeat("監査ログの1行\n", 5000);
    // 更新日時ではなく、名前の日付で判定する
    logFile('audit-2026-11-22.log', $content);
    logFile('laravel-2026-11-23.log');
    logFile('laravel-2026-12-23.log');

    $this->artisan('logs:archive')->expectsOutputToContain('圧縮：1件')->assertSuccessful();

    expect(logFiles())->toBe(['audit-2026-11-22.log.gz', 'laravel-2026-11-23.log', 'laravel-2026-12-23.log'])
        ->and(gzdecode(File::get(storage_path('logs/audit-2026-11-22.log.gz'))))->toBe($content);
});

test('月末は、前の月の最後の日までさかのぼって判定する', function () {
    $this->travelTo(CarbonImmutable::parse('2027-03-31 03:00'));
    logFile('laravel-2027-02-27.log');
    logFile('laravel-2027-02-28.log');

    $this->artisan('logs:archive')->assertSuccessful();
    expect(logFiles())->toBe(['laravel-2027-02-27.log.gz', 'laravel-2027-02-28.log']);
});

test('名前に日付がないログは、最後に書き込んだ日時で判定する', function () {
    logFile('laravel.log', modified: '2026-12-22');
    logFile('worker.log', modified: '2026-11-01');

    $this->artisan('logs:archive')->assertSuccessful();
    expect(logFiles())->toBe(['laravel.log', 'worker.log.gz']);
});

test('圧縮から12か月を過ぎたファイルだけを削除する', function () {
    logFile('laravel-2025-11-01.log.gz', modified: '2025-12-22 23:59');
    logFile('laravel-2025-11-02.log.gz', modified: '2025-12-23 03:00');
    logFile('memo.txt', modified: '2020-01-01');

    $this->artisan('logs:archive')->expectsOutputToContain('削除：1件')->assertSuccessful();
    expect(logFiles())->toBe(['laravel-2025-11-02.log.gz', 'memo.txt']);
});

test('圧縮した日から12か月は残る', function () {
    logFile('laravel-2025-01-01.log');
    $this->artisan('logs:archive');
    $this->artisan('logs:archive');
    expect(logFiles())->toBe(['laravel-2025-01-01.log.gz']);

    $this->travelTo(CarbonImmutable::parse('2027-12-24 03:00'));
    $this->artisan('logs:archive');
    expect(logFiles())->toBe([]);
});

test('同じ名前の圧縮ファイルがあっても、上書きしない', function () {
    logFile('audit-2026-10-01.log', 'new');
    logFile('audit-2026-10-01.log.gz', gzencode('old'));

    $this->artisan('logs:archive')->assertSuccessful();
    expect(gzdecode(File::get(storage_path('logs/audit-2026-10-01.log.gz'))))->toBe('old')
        ->and(gzdecode(File::get(storage_path('logs/audit-2026-10-01.1.log.gz'))))->toBe('new');
});

test('毎日深夜に実行し、dailyチャンネルの自動削除は使わない', function () {
    $this->artisan('schedule:list')->expectsOutputToContain('logs:archive');
    expect(config('logging.channels.daily.days'))->toBe(0)->and(config('logging.channels.audit.days'))->toBe(0);
});
