<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\AuditTarget;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Collection;

/** 監査ログの1件を、画面で読める形にする。 */
class AuditLogPresenter
{
    private const LABELS = [
        'user_id' => 'スタッフ',
        'shift_week_id' => 'シフトの週の番号',
        'start_at' => '開始',
        'end_at' => '終了',
        'work_date' => '勤務日',
        'clock_in_at' => '出勤',
        'clock_out_at' => '退勤',
        'punch_terminal_id' => '使った端末の番号',
        'amount' => '時給',
        'effective_from' => '指定した時給の適用開始日',
        'role' => '役割',
        'status' => '状態',
        'attendance_id' => '出退勤の記録の番号',
        'self_approved' => '自分で承認',
    ];

    private const STATUSES = ['pending' => '申請中', 'approved' => '承認', 'rejected' => '却下'];

    /** @param Collection<int, string> $names ユーザーIDごとの氏名 */
    public function __construct(private Collection $names) {}

    /** @return array<string, mixed> */
    public function present(AuditLog $log): array
    {
        $before = $log->before ?? [];
        $after = $log->after ?? [];

        return [
            'id' => $log->id,
            'created_at' => $log->created_at->format('Y/m/d H:i:s'),
            'actor' => $log->actor_id === null ? null : $this->names->get($log->actor_id),
            'action' => AuditAction::tryFrom($log->action)?->label() ?? $log->action,
            'target' => AuditTarget::labelFor($log->auditable_type),
            'target_id' => $log->auditable_id,
            'subject' => $this->subject($log),
            'ip_address' => $log->ip_address,
            'changes' => array_map(fn (string $key): array => [
                'label' => self::LABELS[$key] ?? $key,
                'before' => $this->value($key, $before[$key] ?? null),
                'after' => $this->value($key, $after[$key] ?? null),
            ], array_keys($before + $after)),
        ];
    }

    /** だれのシフト・打刻・時給か。対象が削除されていて分からなければ null。 */
    private function subject(AuditLog $log): ?string
    {
        $id = $log->auditable_type === User::class
            ? $log->auditable_id
            : $log->after['user_id'] ?? $log->before['user_id'] ?? $log->auditable?->getAttribute('user_id');

        return $id === null ? null : $this->names->get((int) $id);
    }

    private function value(string $key, mixed $value): ?string
    {
        return match (true) {
            $value === null => null,
            $key === 'user_id' => $this->names->get((int) $value) ?? (string) $value,
            $key === 'role' => Role::tryFrom((string) $value)?->label() ?? (string) $value,
            $key === 'status' => self::STATUSES[$value] ?? (string) $value,
            in_array($key, ['work_date', 'effective_from'], true) => substr((string) $value, 0, 10),
            $key === 'amount' => number_format((int) $value).'円',
            is_bool($value) => $value ? 'はい' : 'いいえ',
            is_scalar($value) => (string) $value,
            default => (string) json_encode($value, JSON_UNESCAPED_UNICODE),
        };
    }
}
