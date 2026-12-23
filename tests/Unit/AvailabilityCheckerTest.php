<?php

use App\Services\AvailabilityChecker;
use App\Support\TimeSlot;

test('シフトが希望の時間帯に収まっているかを判定する', function (array $shift, array $wishes, bool $expected) {
    $parse = fn (array $s): array => TimeSlot::parse('2026-12-28', ...$s);

    expect((new AvailabilityChecker)->covers($parse($shift), array_map($parse, $wishes)))->toBe($expected);
})->with([
    'ちょうど同じ' => [['10:00', '15:00'], [['10:00', '15:00']], true],
    '内側' => [['11:00', '14:00'], [['10:00', '15:00']], true],
    '1分早い' => [['09:59', '15:00'], [['10:00', '15:00']], false],
    '1分遅い' => [['10:00', '15:01'], [['10:00', '15:00']], false],
    '希望がない' => [['10:00', '15:00'], [], false],
    '続いている希望をまたぐ' => [['12:00', '16:00'], [['14:00', '18:00'], ['10:00', '14:00']], true],
    'すき間のある希望をまたぐ' => [['12:00', '16:00'], [['10:00', '13:59'], ['14:00', '18:00']], false],
    '日をまたぐ' => [['18:00', '01:00'], [['18:00', '01:00']], true],
    '日をまたいではみ出す' => [['18:00', '02:00'], [['18:00', '01:00']], false],
]);
