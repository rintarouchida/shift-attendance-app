<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Symfony\Component\HttpFoundation\Cookie;

class PunchTerminal extends Model
{
    public const COOKIE = 'punch_terminal';

    /** ブラウザが認める上限に合わせる。打刻のたびに延長する。 */
    private const COOKIE_DAYS = 400;

    protected $fillable = ['name', 'token_hash', 'registered_by', 'last_used_at', 'revoked_at'];

    protected function casts(): array
    {
        return ['last_used_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    protected $hidden = ['token_hash'];

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /** 無効化された端末は見つからないものとして扱う。 */
    public static function findByToken(string $token): ?self
    {
        return self::where('token_hash', self::hashToken($token))->whereNull('revoked_at')->first();
    }

    /** 平文のトークンは、この Cookie にだけ入れる。ほかのサイトからの送信では付かない（SameSite=Strict）。 */
    public static function cookie(string $token): Cookie
    {
        return cookie(self::COOKIE, $token, self::COOKIE_DAYS * 24 * 60, httpOnly: true, sameSite: 'strict');
    }

    /** @return BelongsTo<User, $this> */
    public function registrant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }
}
