<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\Staff\StoreWageRequest;
use App\Http\Requests\Staff\UpdateRoleRequest;
use App\Models\HourlyWage;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class StaffController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', User::class);
        $actor = $request->user();

        return Inertia::render('staff/index', [
            'staff' => User::orderByDesc('is_active')->orderBy('staff_code')->get()
                ->map(fn (User $user): array => [
                    ...$this->summary($user),
                    'can' => [
                        'view' => $actor->can('view', $user),
                        'deactivate' => $actor->can('deactivate', $user),
                        'reactivate' => $actor->can('reactivate', $user),
                    ],
                ]),
            'invitations' => Invitation::whereNull('accepted_at')->latest('id')->get()
                ->map(fn (Invitation $invitation): array => [
                    'id' => $invitation->id,
                    'email' => $invitation->email,
                    'role' => $invitation->role,
                    'expires_at' => $invitation->expires_at->format('Y/m/d H:i'),
                    'is_expired' => $invitation->expires_at->isPast(),
                    'can_resend' => $actor->can('resend', $invitation),
                ]),
            'invitableRoles' => $actor->role->invitableRoles(),
        ]);
    }

    public function show(Request $request, User $user): Response
    {
        Gate::authorize('view', $user);
        Gate::authorize('viewWages', $user);

        return Inertia::render('staff/show', [
            'staff' => $this->summary($user),
            'wages' => $user->hourlyWages()->orderByDesc('effective_from')->get()
                ->map(fn (HourlyWage $wage): array => [
                    'id' => $wage->id,
                    'amount' => $wage->amount,
                    'effective_from' => $wage->effective_from->format('Y/m/d'),
                ]),
            'today' => today()->toDateString(),
            'canUpdateRole' => $request->user()->can('updateRole', $user),
        ]);
    }

    public function updateRole(UpdateRoleRequest $request, User $user): RedirectResponse
    {
        DB::transaction(fn () => $user->forceFill([
            'role' => Role::from($request->string('role')->toString()),
        ])->save());

        return to_route('staff.show', $user)->with('message', 'ロールを変更しました。');
    }

    public function deactivate(User $user): RedirectResponse
    {
        Gate::authorize('deactivate', $user);
        $user->forceFill(['is_active' => false])->save();

        return to_route('staff.index')->with('message', $user->name.'さんを無効化しました。');
    }

    public function reactivate(User $user): RedirectResponse
    {
        Gate::authorize('reactivate', $user);
        $user->forceFill(['is_active' => true])->save();

        return to_route('staff.index')->with('message', $user->name.'さんの無効化を取り消しました。');
    }

    /** 同じ適用開始日で登録し直すと、金額の訂正として上書きする。 */
    public function storeWage(StoreWageRequest $request, User $user): RedirectResponse
    {
        DB::transaction(fn () => $user->hourlyWages()->updateOrCreate(
            ['effective_from' => $request->date('effective_from')],
            ['amount' => $request->integer('amount')],
        ));

        return to_route('staff.show', $user)->with('message', '時給を保存しました。');
    }

    /** @return array{id: int, name: string, email: string, role: Role, staff_code: string|null, is_active: bool} */
    private function summary(User $user): array
    {
        return $user->only(['id', 'name', 'email', 'role', 'staff_code', 'is_active']);
    }
}
