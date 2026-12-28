<?php

namespace App\Services;

use App\Enums\ShiftWeekStatus;
use App\Models\Shift;
use App\Models\ShiftWeek;
use App\Models\User;
use App\Notifications\ShiftChanged;
use App\Notifications\ShiftPublished;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/** ボードの内容を1週間分まとめて保存し、公開と変更をスタッフに知らせる。 */
class SaveShifts
{
    /**
     * @param  list<array{id: int|null, user_id: int, start_at: CarbonImmutable, end_at: CarbonImmutable}>  $items
     * @param  string  $version  画面を開いた時点の版。ほかの人の変更を消さないために確かめる
     */
    public function save(CarbonImmutable $monday, array $items, string $version, bool $publish): ShiftWeek
    {
        ShiftWeek::firstOrCreate(['week_start_date' => $monday->toDateString()]);

        [$week, $wasPublished, $affected] = DB::transaction(function () use ($monday, $items, $version, $publish): array {
            $week = ShiftWeek::where('week_start_date', $monday->toDateString())->lockForUpdate()->firstOrFail();

            if ($week->shiftsVersion() !== $version) {
                throw ValidationException::withMessages(['shifts' => 'ほかの人がこの週のシフトを更新したため、保存できませんでした。最新の内容を確認して、もう一度入力してください。']);
            }

            $wasPublished = $week->status === ShiftWeekStatus::Published;
            $affected = $this->apply($week, $items);

            if ($publish && ! $wasPublished) {
                if ($items === []) {
                    throw ValidationException::withMessages(['shifts' => 'シフトが1件もないため、公開できません。']);
                }

                $week->update(['status' => ShiftWeekStatus::Published, 'published_at' => now()]);
            }

            return [$week, $wasPublished, $affected];
        });

        if ($wasPublished) {
            $this->notify($affected, new ShiftChanged($week));
        } elseif ($publish) {
            $this->notify(array_column($items, 'user_id'), new ShiftPublished($week));
        }

        return $week;
    }

    /**
     * 変わったシフトだけを1件ずつ更新する。まとめて作り直すと、監査ログに実際の変更が残らない。
     *
     * @param  list<array{id: int|null, user_id: int, start_at: CarbonImmutable, end_at: CarbonImmutable}>  $items
     * @return list<int> 影響を受けたユーザーの ID
     */
    private function apply(ShiftWeek $week, array $items): array
    {
        $existing = $week->shifts()->get()->keyBy('id');
        $affected = [];

        foreach ($items as $item) {
            $shift = $item['id'] === null ? new Shift(['shift_week_id' => $week->id]) : $existing->pull($item['id']);

            if ($shift === null || ($shift->exists && $shift->user_id !== $item['user_id'])) {
                throw ValidationException::withMessages(['shifts' => 'シフトをうまく保存できませんでした。画面を読み込み直してください。']);
            }

            $shift->fill(['user_id' => $item['user_id'], 'start_at' => $item['start_at'], 'end_at' => $item['end_at']]);

            if ($shift->isDirty()) {
                $shift->save();
                $affected[] = $shift->user_id;
            }
        }

        foreach ($existing as $removed) {
            $removed->delete();
            $affected[] = $removed->user_id;
        }

        return $affected;
    }

    /** @param list<int> $userIds */
    private function notify(array $userIds, ShiftPublished|ShiftChanged $notification): void
    {
        Notification::send(User::whereKey(array_unique($userIds))->where('is_active', true)->get(), $notification);
    }
}
