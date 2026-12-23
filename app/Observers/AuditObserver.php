<?php

namespace App\Observers;

use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * シフト・打刻・時給の作成、変更、削除を監査ログに残す。
 *
 * クエリビルダでの一括更新・一括削除ではイベントが発火しないため、
 * 対象のモデルは必ず 1 件ずつ Eloquent で変更すること。
 */
class AuditObserver
{
    private const IGNORED = ['id', 'created_at', 'updated_at'];

    public function __construct(private AuditLogger $logger) {}

    public function created(Model $model): void
    {
        $this->logger->record('created', $model, null, Arr::except($model->getAttributes(), self::IGNORED));
    }

    public function updated(Model $model): void
    {
        $after = Arr::except($model->getChanges(), self::IGNORED);

        if ($after !== []) {
            $this->logger->record('updated', $model, Arr::only($model->getRawOriginal(), array_keys($after)), $after);
        }
    }

    public function deleted(Model $model): void
    {
        $this->logger->record('deleted', $model, Arr::except($model->getRawOriginal(), self::IGNORED), null);
    }
}
