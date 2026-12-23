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

    public function weekStart(): CarbonImmutable
    {
        return ShiftWeek::parseStartOrFail((string) $this->route('weekStart'));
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
