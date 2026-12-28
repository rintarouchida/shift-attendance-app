<?php

namespace App\Http\Requests;

use App\Enums\AuditAction;
use App\Enums\AuditTarget;
use App\Models\AuditLog;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchAuditLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', AuditLog::class);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'actor' => ['nullable', 'integer'],
            'action' => ['nullable', Rule::enum(AuditAction::class)],
            'target' => ['nullable', Rule::enum(AuditTarget::class)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', ...($this->filled('from') ? ['after_or_equal:from'] : [])],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['actor' => '操作した人', 'action' => '操作', 'target' => '対象', 'from' => '開始日', 'to' => '終了日'];
    }
}
