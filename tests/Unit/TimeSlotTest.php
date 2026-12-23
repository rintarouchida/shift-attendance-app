<?php

use App\Support\TimeSlot;

test('終了が開始より前なら翌日とみなす', function (string $end, string $expected) {
    expect(TimeSlot::parse('2026-12-31', '18:00', $end)['end_at']->format('Y-m-d H:i'))->toBe($expected);
})->with([['23:59', '2026-12-31 23:59'], ['00:00', '2027-01-01 00:00'], ['17:59', '2027-01-01 17:59']]);

test('重なっている時間帯の添字を返し、隣り合う時間帯は重なりとしない', function () {
    $slot = fn (string $start, string $end): array => TimeSlot::parse('2026-12-28', $start, $end);

    expect(TimeSlot::overlapping([$slot('10:00', '14:00'), $slot('14:00', '18:00')]))->toBe([])
        ->and(TimeSlot::overlapping([$slot('13:00', '18:00'), $slot('10:00', '14:00')]))->toBe([0])
        ->and(TimeSlot::overlapping([$slot('10:00', '20:00'), $slot('11:00', '12:00'), $slot('15:00', '16:00')]))->toBe([1, 2]);
});
