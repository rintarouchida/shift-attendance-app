<?php

namespace App\Http\Requests\Shifts;

use App\Models\ShiftWeek;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateDeadlineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageDeadlines', ShiftWeek::class);
    }

    /** 対象週の月曜日。月曜日以外や存在しない日付のURLは 404 にする。 */
    public function weekStart(): CarbonImmutable
    {
        $value = (string) $this->route('weekStart');
        $date = CarbonImmutable::hasFormat($value, 'Y-m-d') ? CarbonImmutable::parse($value) : null;
        abort_unless($date?->toDateString() === $value && $date->isMonday(), 404);

        return $date;
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'deadline' => [
                'required', 'date_format:Y-m-d\TH:i', 'after:now',
                'before:'.$this->weekStart()->toDateTimeString(),
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'deadline.after' => '締め切りには、これから先の日時を入力してください。',
            'deadline.before' => '締め切りには、対象の週が始まる前の日時を入力してください。',
        ];
    }
}
