<?php

namespace App\Http\Requests\Attendances;

use App\Models\Attendance;
use App\Services\PunchClock;
use App\Support\TimeSlot;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreCorrectionRequest extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            // 他人の打刻は、存在しないものとして扱う
            'attendance_id' => ['nullable', 'integer', Rule::exists(Attendance::class, 'id')->where('user_id', $this->user()->id)],
            'date' => ['required', 'date_format:Y-m-d'],
            'start' => ['required', 'date_format:H:i'],
            'end' => ['nullable', 'date_format:H:i', 'different:start'],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }

    /** @return list<Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $attendance = $this->attendance();
            $clockIn = $this->clockIn();
            $clockOut = $this->clockOut();

            if ($clockIn > now()) {
                $validator->errors()->add('start', 'まだ来ていない時刻は申請できません。');
            } elseif ($clockOut !== null && $clockOut > now()) {
                $validator->errors()->add('end', 'まだ来ていない時刻は申請できません。');
            } elseif ($clockOut === null && ($attendance?->clock_out_at !== null || $clockIn->addHours(PunchClock::FORGOTTEN_AFTER_HOURS) <= now())) {
                // 退勤を空にできるのは、まだ勤務中のときだけ
                $validator->errors()->add('end', '退勤時刻を入力してください。');
            } elseif ($attendance !== null && $clockIn->equalTo($attendance->clock_in_at) && $clockOut?->getTimestamp() === $attendance->clock_out_at?->getTimestamp()) {
                $validator->errors()->add('start', '今の記録と同じ内容です。直したい時刻に変えてください。');
            }
        }];
    }

    public function attendance(): ?Attendance
    {
        return $this->filled('attendance_id') ? $this->user()->attendances()->findOrFail($this->integer('attendance_id')) : null;
    }

    public function clockIn(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->input('date').' '.$this->input('start'));
    }

    public function clockOut(): ?CarbonImmutable
    {
        return $this->filled('end')
            ? TimeSlot::parse($this->input('date'), $this->input('start'), $this->input('end'))['end_at']
            : null;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['end.different' => '出勤と退勤に同じ時刻は入力できません。'];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['date' => '出勤した日', 'start' => '出勤時刻', 'end' => '退勤時刻', 'reason' => '理由'];
    }
}
