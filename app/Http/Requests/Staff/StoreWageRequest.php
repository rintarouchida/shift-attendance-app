<?php

namespace App\Http\Requests\Staff;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreWageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manageWages', $this->route('user'));
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:1', 'max:99999'],
            'effective_from' => ['required', 'date_format:Y-m-d'],
        ];
    }
}
