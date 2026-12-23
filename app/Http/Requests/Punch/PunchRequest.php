<?php

namespace App\Http\Requests\Punch;

use App\Enums\PunchAction;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PunchRequest extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'staff_code' => ['required', 'string', 'regex:/^\d{1,20}$/'],
            'pin' => ['required', 'string', 'digits:4'],
            'action' => ['required', Rule::enum(PunchAction::class)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['staff_code.regex' => 'スタッフ番号は数字で入力してください。'];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['staff_code' => 'スタッフ番号', 'action' => '出勤・退勤'];
    }
}
