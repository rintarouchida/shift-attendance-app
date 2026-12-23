<?php

namespace App\Http\Middleware;

use App\Models\AttendanceCorrection;
use App\Models\AuditLog;
use App\Models\PunchTerminal;
use App\Models\Shift;
use App\Models\ShiftWeek;
use App\Models\StaffingRequirement;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'demo' => (bool) config('app.demo'),
            'auth' => [
                'user' => $request->user(),
                'can' => [
                    'viewStaff' => $request->user()?->can('viewAny', User::class) ?? false,
                    'manageDeadlines' => $request->user()?->can('manageDeadlines', ShiftWeek::class) ?? false,
                    'manageShifts' => $request->user()?->can('manage', Shift::class) ?? false,
                    'manageRequirements' => $request->user()?->can('manage', StaffingRequirement::class) ?? false,
                    'reviewCorrections' => $request->user()?->can('reviewAny', AttendanceCorrection::class) ?? false,
                    'viewAuditLogs' => $request->user()?->can('viewAny', AuditLog::class) ?? false,
                    'manageTerminals' => $request->user()?->can('manage', PunchTerminal::class) ?? false,
                    'submitAvailability' => $request->user()?->can('submitAny', ShiftWeek::class) ?? false,
                ],
            ],
            'flash' => $request->session()->get('message'),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
