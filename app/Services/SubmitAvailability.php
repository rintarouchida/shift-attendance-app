<?php

namespace App\Services;

use App\Models\ShiftWeek;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** シフト希望を、その週の分まるごと置き換えて保存する。 */
class SubmitAvailability
{
    /** @param list<array{start_at: CarbonImmutable, end_at: CarbonImmutable}> $slots */
    public function submit(ShiftWeek $week, User $user, array $slots): void
    {
        DB::transaction(function () use ($week, $user, $slots): void {
            // 締め切りの変更や二重送信と重ならないよう、週の行をロックしてから判定する
            $week = ShiftWeek::whereKey($week->id)->lockForUpdate()->firstOrFail();

            if (! $week->isAcceptingSubmissions()) {
                throw ValidationException::withMessages(['slots' => '締め切りを過ぎたため、提出できません。']);
            }

            $week->availabilities()->where('user_id', $user->id)->delete();
            $week->availabilities()->createMany(
                array_map(fn (array $slot): array => [...$slot, 'user_id' => $user->id], $slots),
            );
            $week->submissions()->updateOrCreate(['user_id' => $user->id], ['submitted_at' => now()]);
        });
    }
}
