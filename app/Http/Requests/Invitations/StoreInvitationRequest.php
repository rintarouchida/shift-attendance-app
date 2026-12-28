<?php

namespace App\Http\Requests\Invitations;

use App\Enums\Role;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        // 不正なロールは、権限エラーではなく入力エラーとして rules() で返す
        return $this->user()->can('create', [Invitation::class, $this->enum('role', Role::class)]);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique(User::class, 'email'),
                Rule::unique(Invitation::class, 'email')->whereNull('accepted_at'),
            ],
            'role' => ['required', Rule::enum(Role::class)->only($this->user()->role->invitableRoles())],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['email.unique' => 'このメールアドレスは登録済みか、招待中です。招待中の場合は、一覧の「もう一度送る」を押してください。'];
    }
}
