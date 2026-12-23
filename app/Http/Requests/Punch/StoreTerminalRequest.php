<?php

namespace App\Http\Requests\Punch;

use App\Models\PunchTerminal;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreTerminalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', PunchTerminal::class);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:50']];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['name' => '端末の名前'];
    }
}
