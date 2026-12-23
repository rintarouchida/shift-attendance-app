<?php

use App\Services\StaffingCalculator;
use Carbon\CarbonImmutable;

const MONDAY = '2026-12-28';

/** @param list<array{string, string}> $shifts */
function calculateStaffing(array $requirements, array $shifts): array
{
    return (new StaffingCalculator)->calculate(
        CarbonImmutable::parse(MONDAY),
        $requirements,
        array_map(fn (array $s): array => ['start_at' => CarbonImmutable::parse($s[0]), 'end_at' => CarbonImmutable::parse($s[1])], $shifts),
    );
}

test('10時台の配置人数は、その1時間でもっとも少ない瞬間の人数', function (array $times, int $expected) {
    $shifts = array_map(fn (array $t): array => [MONDAY.' '.$t[0], MONDAY.' '.$t[1]], $times);

    expect(calculateStaffing([], $shifts)['days'][0]['hours'][10]['placed'])->toBe($expected);
})->with([
    '誰もいない' => [[], 0],
    'ちょうど1時間' => [[['10:00', '11:00']], 1],
    '直前に終わる' => [[['09:00', '10:00']], 0],
    '直後に始まる' => [[['11:00', '12:00']], 0],
    '1分遅く始まる' => [[['10:01', '12:00']], 0],
    '1分早く終わる' => [[['09:00', '10:59']], 0],
    '途中で交代し、すき間がない' => [[['09:00', '10:30'], ['10:30', '12:00']], 1],
    '途中で交代し、1分のすき間がある' => [[['09:00', '10:30'], ['10:31', '12:00']], 0],
    '1人は通し、1人は途中まで' => [[['09:00', '12:00'], ['09:00', '10:30']], 1],
    '交代が2回ある' => [[['09:00', '10:20'], ['10:20', '10:40'], ['10:40', '12:00']], 1],
    '2人が重なって交代' => [[['09:00', '10:40'], ['10:20', '12:00']], 1],
]);

test('不足時間は、足りない人数を時間ごとに合計する', function () {
    // 1 = 月曜。10時台に3人、11時台に1人必要なところへ、10〜12時に1人だけ入れる
    $result = calculateStaffing([1 => [10 => 3, 11 => 1]], [[MONDAY.' 10:00', MONDAY.' 12:00']]);

    expect($result['shortage_hours'])->toBe(2)
        ->and($result['days'][0]['hours'][10])->toBe(['required' => 3, 'placed' => 1]);
});

test('人が余っている時間帯で、ほかの時間帯の不足を打ち消さない', function () {
    $two = [MONDAY.' 10:00', MONDAY.' 11:00'];

    expect(calculateStaffing([1 => [10 => 1, 11 => 1]], [$two, $two])['shortage_hours'])->toBe(1);
});

test('日をまたぐ勤務は、翌日の曜日の時間帯に数える', function () {
    // 2 = 火曜の0時台と1時台
    $result = calculateStaffing([2 => [0 => 1, 1 => 1]], [['2026-12-28 18:00', '2026-12-29 01:00']]);

    expect($result['days'][1]['hours'][0]['placed'])->toBe(1)
        ->and($result['days'][1]['hours'][1]['placed'])->toBe(0)
        ->and($result['shortage_hours'])->toBe(1);
});

test('前の週の日曜から続く勤務を月曜に数え、日曜の必要人数は週の最後に対応する', function () {
    $result = calculateStaffing([0 => [23 => 1], 1 => [0 => 1]], [['2026-12-27 22:00', '2026-12-28 01:00'], ['2027-01-03 22:00', '2027-01-04 01:00']]);

    expect($result['shortage_hours'])->toBe(0)
        ->and($result['days'][6]['date'])->toBe('2027-01-03')
        ->and($result['days'][6]['hours'][23])->toBe(['required' => 1, 'placed' => 1]);
});
