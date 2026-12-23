<?php

use App\Models\HourlyWage;
use App\Services\PayrollCalculator;
use App\Services\WorkTimeCalculator;
use App\Support\WorkTime;
use Carbon\CarbonImmutable;

function work(int $regular, int $night, int $wage): array
{
    return ['time' => new WorkTime($regular + $night, 0, $regular, $night), 'wage' => $wage];
}

test('仕様書の計算例：時給1,200円で18:00〜翌1:00なら8,400円', function () {
    $time = (new WorkTimeCalculator)->calculate(CarbonImmutable::parse('2026-12-21 18:00'), CarbonImmutable::parse('2026-12-22 01:00'));

    expect((new PayrollCalculator)->total([['time' => $time, 'wage' => 1200]]))->toBe(8400);
});

test('1円未満は、合計してから四捨五入する', function (array $works, int $expected) {
    expect((new PayrollCalculator)->total($works))->toBe($expected);
})->with([
    '勤務なし' => [[], 0],
    '0.5円は切り上げ' => [[work(1, 0, 30)], 1],
    '0.48円は切り捨て' => [[work(1, 0, 29)], 0],
    // 1回ごとに丸めると 1円 × 3 = 3円になる
    '0.5円の勤務が3回で1.5円' => [[work(1, 0, 30), work(1, 0, 30), work(1, 0, 30)], 2],
    '深夜は25%増し' => [[work(0, 60, 1000)], 1250],
    '途中で時給が変わる' => [[work(60, 0, 1000), work(60, 0, 1100)], 2100],
]);

test('勤務日の時点で適用されている時給を使う', function (string $date, ?int $expected) {
    // 並び順に頼らないことも確かめるため、新しい順にしない
    $wages = array_map(
        fn (array $w): HourlyWage => (new HourlyWage)->setRawAttributes(['amount' => $w[0], 'effective_from' => $w[1]]),
        [[1100, '2026-04-01'], [1300, '2026-12-16'], [1200, '2026-10-01']],
    );

    expect((new PayrollCalculator)->wageOn($wages, CarbonImmutable::parse($date)))->toBe($expected);
})->with([
    ['2026-03-31', null], ['2026-04-01', 1100], ['2026-09-30', 1100], ['2026-10-01', 1200], ['2026-12-15', 1200], ['2026-12-16', 1300],
]);
