<?php

namespace App\Http\Requests\Shifts;

use App\Models\StaffingRequirement;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStaffingRequirementsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', StaffingRequirement::class);
    }

    /**
     * counts[曜日 0〜6][時 0〜23] = 必要人数。
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'counts' => ['required', 'array', 'list', 'size:7'],
            'counts.*' => ['required', 'array', 'list', 'size:24'],
            'counts.*.*' => ['required', 'integer', 'between:0,99'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['counts.*.*.*' => '必要な人数は、0〜99の整数で入力してください。'];
    }
}
