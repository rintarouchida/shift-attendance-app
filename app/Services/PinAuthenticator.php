<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** スタッフ番号とPINで本人を確かめる。5回間違えたら、その番号を5分間ロックする。 */
class PinAuthenticator
{
    private const MAX_FAILURES = 5;

    private const LOCK_SECONDS = 300;

    /** 間違えた回数を覚えておく時間。 */
    private const FAILURE_MEMORY_SECONDS = 3600;

    public function authenticate(string $staffCode, string $pin): User
    {
        $lockKey = 'punch-lock:'.$staffCode;
        $failureKey = 'punch-failure:'.$staffCode;

        if (RateLimiter::tooManyAttempts($lockKey, 1)) {
            $this->failLocked(RateLimiter::availableIn($lockKey));
        }

        $user = User::where('staff_code', $staffCode)->where('is_active', true)->first();

        if ($user?->pin_hash !== null && Hash::check($pin, $user->pin_hash)) {
            RateLimiter::clear($failureKey);

            return $user;
        }

        // 存在しない番号も同じように数え、番号の有無を悟らせない
        if (RateLimiter::hit($failureKey, self::FAILURE_MEMORY_SECONDS) >= self::MAX_FAILURES) {
            RateLimiter::hit($lockKey, self::LOCK_SECONDS);
            RateLimiter::clear($failureKey);
            $this->failLocked(self::LOCK_SECONDS);
        }

        throw ValidationException::withMessages(['pin' => 'スタッフ番号か暗証番号がまちがっています。']);
    }

    private function failLocked(int $seconds): never
    {
        throw ValidationException::withMessages([
            'pin' => '暗証番号を続けてまちがえたため、今は使えません。約'.max(1, (int) ceil($seconds / 60)).'分後に、もう一度入力してください。',
        ]);
    }
}
