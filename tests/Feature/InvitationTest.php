<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\StaffInvited;
use App\Services\InvitationSender;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

/** 招待を送り、メールに書かれたリンクを返す。 */
function inviteAndGetUrl(string $email = 'new@example.com', Role $role = Role::Staff): string
{
    Notification::fake();
    app(InvitationSender::class)->invite(User::factory()->owner()->create(), $email, $role);

    return sentInvitationUrl();
}

function sentInvitationUrl(): string
{
    return Notification::sent(new AnonymousNotifiable, StaffInvited::class)->last()->url;
}

const REGISTRATION = ['name' => '新人 花子', 'password' => 'new-password', 'password_confirmation' => 'new-password'];

test('招待できるロールは、招待する人のロールで決まる', function (string $actor, string $role, bool $allowed) {
    Notification::fake();
    $user = User::factory()->create(['role' => $actor]);

    $response = $this->actingAs($user)->post(route('invitations.store'), ['email' => 'new@example.com', 'role' => $role]);

    if ($allowed) {
        $response->assertRedirect(route('staff.index'));
        expect(Invitation::sole()->role->value)->toBe($role);
        Notification::assertSentOnDemand(StaffInvited::class, fn ($n, $channels, $to) => $to->routes['mail'] === 'new@example.com');
    } else {
        $response->assertForbidden();
        expect(Invitation::count())->toBe(0);
        Notification::assertNothingSent();
    }
})->with([
    ['owner', 'owner', false], ['owner', 'manager', true], ['owner', 'staff', true],
    ['manager', 'owner', false], ['manager', 'manager', false], ['manager', 'staff', true],
    ['staff', 'owner', false], ['staff', 'manager', false], ['staff', 'staff', false],
]);

test('登録済みと招待中のメールアドレス、存在しないロールは受け付けない', function () {
    Notification::fake();
    $owner = User::factory()->owner()->create();
    app(InvitationSender::class)->invite($owner, 'pending@example.com', Role::Staff);
    $this->actingAs($owner);

    $this->post(route('invitations.store'), ['email' => $owner->email, 'role' => 'staff'])->assertSessionHasErrors('email');
    $this->post(route('invitations.store'), ['email' => 'pending@example.com', 'role' => 'staff'])->assertSessionHasErrors('email');
    $this->post(route('invitations.store'), ['email' => 'new@example.com', 'role' => 'admin'])->assertSessionHasErrors('role');
    expect(Invitation::count())->toBe(1);
});

test('招待メールはキューに入り、リンクのトークンは平文で保存されない', function () {
    config(['queue.default' => 'database']);
    $invitation = app(InvitationSender::class)->invite(User::factory()->owner()->create(), 'new@example.com', Role::Staff);

    $payload = DB::table('jobs')->sole()->payload;
    expect($payload)->not->toContain('/invitation/')
        ->and($invitation->token_hash)->toHaveLength(64);
});

test('招待メールの本文が日本語で表示される', function () {
    $html = (string) (new StaffInvited('http://localhost/invitation/x', Role::Manager))->toMail(new AnonymousNotifiable)->render();

    expect($html)->toContain('店長として招待されました')
        ->toContain('72時間')
        ->toContain('ボタンを押せない場合は')
        ->not->toContain('Regards');
});

test('招待から本登録まで通り、スタッフ番号とPINが発行される', function () {
    User::factory()->create(['staff_code' => '2010']);
    $url = inviteAndGetUrl(role: Role::Manager);

    $this->get($url)->assertOk()->assertInertia(fn ($page) => $page
        ->component('auth/register')->where('email', 'new@example.com'));

    // メールアドレスやロールを送りつけても、招待の内容が使われる
    $this->post($url, [...REGISTRATION, 'email' => 'evil@example.com', 'role' => 'owner'])
        ->assertRedirect(route('registration.complete'));

    $user = User::where('email', 'new@example.com')->sole();
    expect($user->role)->toBe(Role::Manager)
        ->and($user->is_active)->toBeTrue()
        ->and((int) $user->staff_code)->toBeGreaterThan(2010)
        ->and(Hash::check('new-password', $user->password))->toBeTrue()
        ->and(Invitation::sole()->accepted_at)->not->toBeNull();
    $this->assertAuthenticatedAs($user);

    $complete = $this->get(route('registration.complete'))->assertInertia(fn ($page) => $page
        ->component('auth/registration-complete')
        ->where('staffCode', $user->staff_code));
    $pin = $complete->inertiaProps('pin');
    expect($pin)->toMatch('/^\d{4}$/');
    expect(Hash::check($pin, $user->pin_hash))->toBeTrue();

    // PINは一度しか表示しない
    $this->get(route('registration.complete'))->assertRedirect(route('dashboard'));

    $log = AuditLog::where('auditable_type', User::class)->sole();
    expect($log->only(['action', 'actor_id', 'auditable_id', 'before', 'after']))->toBe([
        'action' => 'created', 'actor_id' => $user->id, 'auditable_id' => $user->id,
        'before' => null, 'after' => ['role' => 'manager'],
    ]);
});

test('72時間を過ぎたリンクは使えず、再送した新しいリンクで登録できる', function () {
    $oldUrl = inviteAndGetUrl();

    $this->travel(72)->hours();
    $this->travel(1)->seconds();
    $this->get($oldUrl)->assertForbidden()->assertInertia(fn ($page) => $page->component('auth/invitation-invalid'));
    $this->post($oldUrl, REGISTRATION)->assertForbidden();

    $this->actingAs(User::factory()->manager()->create())
        ->post(route('invitations.resend', Invitation::sole()))->assertRedirect(route('staff.index'));
    auth()->logout();

    $this->get(sentInvitationUrl())->assertOk();
});

test('有効期限の直前までは登録画面を開ける', function () {
    $url = inviteAndGetUrl();
    $this->travel(71)->hours();
    $this->get($url)->assertOk();
});

test('再送すると、期限内でも以前のリンクは使えなくなる', function () {
    $oldUrl = inviteAndGetUrl();
    app(InvitationSender::class)->resend(Invitation::sole());

    $this->get($oldUrl)->assertForbidden();
    $this->get(sentInvitationUrl())->assertOk();
});

test('使用済みのリンクと改ざんされたリンクは使えない', function () {
    $url = inviteAndGetUrl();
    $this->get($url.'0')->assertForbidden();

    $this->post($url, REGISTRATION)->assertRedirect();
    auth()->logout();
    $this->get($url)->assertForbidden();
    $this->post($url, REGISTRATION)->assertForbidden();
    expect(User::where('email', 'new@example.com')->count())->toBe(1);
});

test('店長は店長あての招待を再送できず、登録済みの招待は誰も再送できない', function () {
    inviteAndGetUrl(role: Role::Manager);
    $invitation = Invitation::sole();

    $this->actingAs(User::factory()->manager()->create())->post(route('invitations.resend', $invitation))->assertForbidden();

    $invitation->update(['accepted_at' => now()]);
    $this->actingAs(User::factory()->owner()->create())->post(route('invitations.resend', $invitation))->assertForbidden();
});
