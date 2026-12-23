<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** 監査ログを DB に記録し、改ざん検知用の控えをファイルにも残す。 */
class AuditLogger
{
    private ?User $actor = null;

    /**
     * ログインを使わない処理で、変更の操作者を指定する。
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function actingAs(User $actor, Closure $callback): mixed
    {
        $previous = $this->actor;
        $this->actor = $actor;

        try {
            return $callback();
        } finally {
            $this->actor = $previous;
        }
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function record(string $action, Model $target, ?array $before, ?array $after, ?User $actor = null): AuditLog
    {
        $log = AuditLog::create([
            'actor_id' => $actor->id ?? $this->actor->id ?? Auth::id(),
            'action' => $action,
            'auditable_type' => $target->getMorphClass(),
            'auditable_id' => $target->getKey(),
            'before' => $before,
            'after' => $after,
            // コンソールから実行した変更には、利用者のIPアドレスがない
            'ip_address' => app()->runningInConsole() && ! app()->runningUnitTests() ? null : request()->ip(),
        ]);

        // ロールバックされた変更を控えに残さないよう、コミット後に書く
        DB::afterCommit(fn () => Log::channel('audit')->info($action, $log->attributesToArray()));

        return $log;
    }
}
