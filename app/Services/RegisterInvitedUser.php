<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** 招待を本登録に変え、スタッフ番号と打刻用PINを発行する。 */
class RegisterInvitedUser
{
    private const FIRST_STAFF_CODE = 1001;

    public function __construct(private AuditLogger $logger) {}

    /** @return array{user: User, pin: string} PINの平文はここで一度だけ返す */
    public function register(Invitation $invitation, string $name, string $password): array
    {
        $pin = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);

        $user = DB::transaction(function () use ($invitation, $name, $password, $pin): User {
            // 同じリンクが同時に送信されても、登録は 1 回だけにする
            $invitation = Invitation::whereKey($invitation->id)->lockForUpdate()->firstOrFail();

            if (! $invitation->isUsable()) {
                throw ValidationException::withMessages(['name' => 'この招待は、すでに使われたか、使える期間が過ぎています。']);
            }

            if (User::where('email', $invitation->email)->exists()) {
                throw ValidationException::withMessages(['name' => 'このメールアドレスはすでに登録されています。']);
            }

            $user = (new User)->forceFill([
                'name' => $name,
                'email' => $invitation->email,
                // 招待メールのリンクを開けたことで、メールアドレスを確認済みとみなす
                'email_verified_at' => now(),
                'password' => $password,
                'role' => $invitation->role,
                'staff_code' => $this->nextStaffCode(),
                'pin_hash' => $pin,
                'is_active' => true,
            ]);
            $user->save();

            $invitation->update(['accepted_at' => now()]);
            $this->logger->record('created', $user, null, ['role' => $user->role->value], $user);

            return $user;
        }, 3);

        return ['user' => $user, 'pin' => $pin];
    }

    private function nextStaffCode(): string
    {
        // 文字列のままだと "999" > "1000" になるため、数値にして比べる
        $max = User::lockForUpdate()->pluck('staff_code')->map(fn (?string $code): int => (int) $code)->max();

        return (string) max(self::FIRST_STAFF_CODE, (int) $max + 1);
    }
}
