<?php

namespace App\Http\Requests\Shifts;

use App\Models\ShiftWeek;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SubmitAvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('submit', $this->week());
    }

    public function week(): ShiftWeek
    {
        $week = $this->route('shiftWeek');
        assert($week instanceof ShiftWeek);

        return $week;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $monday = $this->week()->week_start_date;

        return [
            'slots' => ['present', 'array', 'list', 'max:50'],
            'slots.*.date' => [
                'required', 'date_format:Y-m-d',
                'after_or_equal:'.$monday->toDateString(),
                'before:'.$monday->addWeek()->toDateString(),
            ],
            'slots.*.start' => ['required', 'date_format:H:i'],
            'slots.*.end' => ['required', 'date_format:H:i', 'different:slots.*.start'],
            // 入力忘れと区別するため、空で出すときは「出勤できる日なし」を明示してもらう
            'unavailable' => ['boolean'],
        ];
    }

    /** @return list<Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->boolean('unavailable') !== ($this->slots() === [])) {
                $validator->errors()->add('slots', '出勤できる時間帯を入力するか、「出勤できる日なし」を選んでください。');

                return;
            }

            $previousEnd = null;

            foreach (collect($this->slots())->sortBy('start_at', SORT_REGULAR) as $index => $slot) {
                if ($previousEnd !== null && $slot['start_at'] < $previousEnd) {
                    $validator->errors()->add("slots.{$index}.start", 'ほかの時間帯と重なっています。');
                }

                $previousEnd = max($previousEnd, $slot['end_at']);
            }
        }];
    }

    /**
     * 終了が開始より前の時間帯は、翌日までの勤務とみなす。
     *
     * @return list<array{start_at: CarbonImmutable, end_at: CarbonImmutable}>
     */
    public function slots(): array
    {
        return array_map(function (array $slot): array {
            $start = CarbonImmutable::parse("{$slot['date']} {$slot['start']}");
            $end = CarbonImmutable::parse("{$slot['date']} {$slot['end']}");

            return ['start_at' => $start, 'end_at' => $end <= $start ? $end->addDay() : $end];
        }, $this->input('slots'));
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'slots.*.date.*' => '対象の週の日付を指定してください。',
            'slots.*.end.different' => '開始と終了に同じ時刻は指定できません。',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['slots.*.start' => '開始時刻', 'slots.*.end' => '終了時刻'];
    }
}
