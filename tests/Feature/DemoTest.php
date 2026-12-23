<?php

use App\Models\DemoMail;
use App\Models\Store;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Mail;

/** 起動時に決まる設定も含めて、デモ環境に切り替える。 */
function enableDemo(): void
{
    config(['app.demo' => true]);
    (new AppServiceProvider(app()))->boot();
}

test('デモ環境のログイン画面にだけ、デモアカウントを表示する', function () {
    $this->get(route('login'))->assertInertia(fn ($page) => $page->has('demoAccounts', 0)->where('demo', false)->where('canResetPassword', true));

    enableDemo();
    $this->get(route('login'))->assertInertia(fn ($page) => $page->has('demoAccounts', 3)->where('demo', true)->where('canResetPassword', false));
});

test('表示したデモアカウントで、実際にログインできる', function () {
    enableDemo();
    $this->seed(DatabaseSeeder::class);

    foreach ($this->get(route('login'))->inertiaProps('demoAccounts') as $account) {
        $this->post(route('login.store'), ['email' => $account['email'], 'password' => $account['password']])->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->post(route('logout'));
    }
});

test('デモ環境では、ログインや打刻ができなくなる変更を止める', function (string $method, string $route, array $input) {
    $user = User::factory()->create(['password' => 'password', 'pin_hash' => '1234']);
    $before = $user->refresh()->getAttributes();
    enableDemo();

    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])
        ->{$method}(route($route), $input)->assertRedirect()->assertSessionHasErrors('demo');
    expect($user->refresh()->getAttributes())->toBe($before);

    // 同じ入力が、デモ環境でなければ通る（入力の誤りで止まっているのではない）
    config(['app.demo' => false]);
    $this->{$method}(route($route), $input)->assertSessionHasNoErrors();
    expect($user->refresh()->getAttributes())->not->toBe($before);
})->with([
    'パスワード' => ['put', 'user-password.update', ['current_password' => 'password', 'password' => 'New-password-1', 'password_confirmation' => 'New-password-1']],
    'PIN' => ['put', 'pin.update', ['current_password' => 'password', 'pin' => '9876', 'pin_confirmation' => '9876']],
    'プロフィール' => ['patch', 'profile.update', ['name' => '別の名前', 'email' => 'other@example.com']],
    '2段階認証' => ['post', 'two-factor.enable', []],
]);

test('デモ環境では、パスワードリセットのメールを出さない', function () {
    $user = User::factory()->create();
    enableDemo();

    $this->post(route('password.email'), ['email' => $user->email])->assertSessionHasErrors('email');
    expect(DemoMail::count())->toBe(0);
});

test('デモ環境では、デモアカウントを無効化できず、ロールも変えられない', function () {
    $this->seed(DatabaseSeeder::class);
    $owner = User::firstWhere('email', 'owner@example.com');
    $demoStaff = User::firstWhere('email', 'staff@example.com');
    $other = User::firstWhere('email', 'staff2@example.com');
    $this->actingAs($owner);
    expect($owner->can('deactivate', $demoStaff))->toBeTrue();

    enableDemo();
    $this->post(route('staff.deactivate', $demoStaff))->assertForbidden();
    expect($owner->can('updateRole', $demoStaff))->toBeFalse()
        ->and($owner->can('deactivate', $other))->toBeTrue()
        ->and($demoStaff->refresh()->is_active)->toBeTrue();
});

test('デモ環境では、設定にかかわらずメールを送らず、画面に表示する', function () {
    config(['mail.default' => 'smtp']);
    enableDemo();
    expect(config('mail.default'))->toBe('demo');

    Mail::html('<p>本文です</p>', fn ($message) => $message->to('someone@example.com')->subject('件名です'));

    $mail = DemoMail::sole();
    $this->actingAs(User::factory()->create());
    $this->get(route('demo-mails.index'))->assertOk()
        ->assertInertia(fn ($page) => $page->has('mails', 1)->where('mails.0.subject', '件名です')->where('mails.0.recipients', 'someone@example.com')->missing('mails.0.html'));
    $this->get(route('demo-mails.show', $mail))->assertInertia(fn ($page) => $page->where('mail.html', '<p>本文です</p>'));
});

test('デモ環境でなければ、メールの画面は存在しない', function () {
    $mail = DemoMail::create(['recipients' => 'a@example.com', 'subject' => 'x', 'html' => 'x']);
    $this->actingAs(User::factory()->owner()->create());

    $this->get(route('demo-mails.index'))->assertNotFound();
    $this->get(route('demo-mails.show', $mail))->assertNotFound();
});

test('ログインしていなければ、デモ環境でもメールは見られない', function () {
    enableDemo();
    $this->get(route('demo-mails.index'))->assertRedirect(route('login'));
});

test('デモ環境でなければ、リセットしてもデータは消えない', function () {
    Store::create(['name' => '本物の店']);

    $this->artisan('demo:reset')->assertFailed();
    expect(Store::sole()->name)->toBe('本物の店')->and(app()->isDownForMaintenance())->toBeFalse();
});

test('日次リセットは、デモ環境のときだけ予定に入る', function () {
    $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains((string) $event->command, 'demo:reset'));

    expect($event->filtersPass(app()))->toBeFalse();
    config(['app.demo' => true]);
    expect($event->filtersPass(app()))->toBeTrue()->and($event->expression)->toBe('0 4 * * *');
});
