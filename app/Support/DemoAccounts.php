<?php

namespace App\Support;

use App\Enums\Role;

/** デモ環境のログイン画面に載せるアカウント。シーダーも同じ値を使う。 */
class DemoAccounts
{
    public const PASSWORD = 'password';

    public const OWNER = 'owner@example.com';

    public const MANAGER = 'manager@example.com';

    public const STAFF = 'staff@example.com';

    /** @return list<array{role: string, email: string, password: string}> */
    public static function forLogin(): array
    {
        if (! config('app.demo')) {
            return [];
        }

        return [
            ['role' => Role::Owner->label(), 'email' => self::OWNER, 'password' => self::PASSWORD],
            ['role' => Role::Manager->label(), 'email' => self::MANAGER, 'password' => self::PASSWORD],
            ['role' => Role::Staff->label(), 'email' => self::STAFF, 'password' => self::PASSWORD],
        ];
    }

    /** デモ環境で、ほかの人もログインに使うアカウントか。 */
    public static function isProtected(string $email): bool
    {
        return config('app.demo') && in_array($email, [self::OWNER, self::MANAGER, self::STAFF], true);
    }
}
