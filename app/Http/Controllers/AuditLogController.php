<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Enums\AuditTarget;
use App\Http\Requests\SearchAuditLogRequest;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogPresenter;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

/** 監査ログの検索。記録は変更も削除もできない。 */
class AuditLogController extends Controller
{
    private const PER_PAGE = 50;

    public function index(SearchAuditLogRequest $request): Response
    {
        $filters = $request->safe()->only(['actor', 'action', 'target', 'from', 'to']);
        $names = User::orderBy('staff_code')->pluck('name', 'id');
        $presenter = new AuditLogPresenter($names);

        $logs = AuditLog::with('auditable')
            ->when($filters['actor'] ?? null, fn ($query, $actor) => $query->where('actor_id', $actor))
            ->when($filters['action'] ?? null, fn ($query, $action) => $query->where('action', $action))
            ->when($filters['target'] ?? null, fn ($query, $target) => $query
                ->where('auditable_type', AuditTarget::from($target)->modelClass()))
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->where('created_at', '>=', CarbonImmutable::parse($from)))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->where('created_at', '<', CarbonImmutable::parse($to)->addDay()))
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return Inertia::render('audit-logs/index', [
            'logs' => array_map($presenter->present(...), $logs->items()),
            'page' => [
                'total' => $logs->total(),
                'current' => $logs->currentPage(),
                'last' => $logs->lastPage(),
                'previous' => $logs->previousPageUrl(),
                'next' => $logs->nextPageUrl(),
            ],
            'filters' => array_map(fn (mixed $value): ?string => $value === null ? null : (string) $value, $filters),
            'options' => [
                'actors' => $names->map(fn (string $name, int $id): array => ['value' => (string) $id, 'label' => $name])->values(),
                'actions' => array_map(fn (AuditAction $a): array => ['value' => $a->value, 'label' => $a->label()], AuditAction::cases()),
                'targets' => array_map(fn (AuditTarget $t): array => ['value' => $t->value, 'label' => $t->label()], AuditTarget::cases()),
            ],
        ]);
    }
}
