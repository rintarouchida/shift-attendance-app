<?php

namespace App\Http\Requests\Shifts;

use App\Models\Shift;
use App\Models\ShiftWeek;
use App\Models\User;
use App\Support\TimeSlot;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** ボードの保存・公開と、保存前の注意表示の計算で共通に使う。 */
class SaveShiftsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', Shift::class);
    }

    public function monday(): CarbonImmutable
    {
        return ShiftWeek::parseStartOrFail((string) $this->route('weekStart'));
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $monday = $this->monday();

        return [
            'version' => ['required', 'string'],
            'publish' => ['boolean'],
            'shifts' => ['present', 'array', 'list', 'max:500'],
            'shifts.*.id' => ['nullable', 'integer', 'distinct'],
            'shifts.*.user_id' => ['required', 'integer'],
            'shifts.*.date' => [
                'required', 'date_format:Y-m-d',
                'after_or_equal:'.$monday->toDateString(),
                'before:'.$monday->addWeek()->toDateString(),
            ],
            'shifts.*.start' => ['required', 'date_format:H:i'],
            'shifts.*.end' => ['required', 'date_format:H:i', 'different:shifts.*.start'],
        ];
    }

    /** @return list<Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $monday = $this->monday();

            if ($monday->addWeek() <= now()) {
                $validator->errors()->add('shifts', 'もう終わった週のシフトは変更できません。');

                return;
            }

            $items = $this->items();
            $users = User::whereKey(array_unique(array_column($items, 'user_id')))->get()->keyBy('id');

            foreach ($items as $item) {
                $user = $users->get($item['user_id']);

                // 無効化された人は、すでに入っているシフトを残すことだけできる
                if ($user === null || ($item['id'] === null && ! $user->is_active)) {
                    $validator->errors()->add('shifts', ($user->name ?? '登録されていない人').'は、今は新しいシフトに入れられません。');

                    return;
                }
            }

            $this->checkOverlaps($validator, $monday, $items, $users->map(fn (User $user): string => $user->name)->all());
        }];
    }

    /** @return list<array{id: int|null, user_id: int, start_at: CarbonImmutable, end_at: CarbonImmutable}> */
    public function items(): array
    {
        return array_map(fn (array $shift): array => [
            'id' => isset($shift['id']) ? (int) $shift['id'] : null,
            'user_id' => (int) $shift['user_id'],
            ...TimeSlot::parse($shift['date'], $shift['start'], $shift['end']),
        ], $this->input('shifts'));
    }

    /**
     * 前後の週のシフトも含めて、同じ人の勤務が重ならないことを確かめる。
     *
     * @param  list<array{id: int|null, user_id: int, start_at: CarbonImmutable, end_at: CarbonImmutable}>  $items
     * @param  array<int, string>  $names
     */
    private function checkOverlaps(Validator $validator, CarbonImmutable $monday, array $items, array $names): void
    {
        $neighbors = Shift::whereIn('user_id', array_keys($names))
            ->whereRelation('shiftWeek', 'week_start_date', '!=', $monday->toDateString())
            ->where('end_at', '>', $monday)->where('start_at', '<', $monday->addDays(8))
            ->get()->map(fn (Shift $shift): array => $shift->only(['user_id', 'start_at', 'end_at']))->all();

        foreach (collect([...$items, ...$neighbors])->groupBy('user_id') as $userId => $shifts) {
            foreach (TimeSlot::overlapping($shifts->all()) as $key) {
                $date = $shifts[$key]['start_at']->isoFormat('M月D日(ddd)');
                $validator->errors()->add('shifts', "{$names[$userId]}さんの{$date}のシフトが、ほかのシフトと重なっています。");
            }
        }
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'shifts.*.date.*' => '表示している週の中の日付を選んでください。',
            'shifts.*.end.different' => '開始と終了に同じ時刻は入力できません。',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['shifts.*.start' => '開始時刻', 'shifts.*.end' => '終了時刻'];
    }
}
