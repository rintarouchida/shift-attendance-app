<?php

use App\Models\User;
use App\Notifications\ResetPassword;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

test('無効化されたユーザーはログインできない', function () {
    $user = User::factory()->inactive()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => __('auth.failed')]);

    $this->assertGuest();
});

test('5回失敗すると、正しいパスワードでもロックされる', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $i) {
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong']);
    }

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toContain('ログインを何度も試したため');

    $this->assertGuest();
});

test('招待制のため、自由な新規登録とアカウント削除のルートはない', function () {
    expect(Route::has('register'))->toBeFalse()
        ->and(Route::has('profile.destroy'))->toBeFalse();
});

test('画面に渡すユーザー情報に秘密の値を含めない', function () {
    $user = User::factory()->create(['pin_hash' => '1234']);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->where('auth.user.id', $user->id)
            ->missing('auth.user.pin_hash')
            ->missing('auth.user.password'));
});

test('パスワード再設定のメールは日本語で、暗号化してキューに入れる', function () {
    $user = User::factory()->create();
    $notification = new ResetPassword('secret-token');

    expect($notification)->toBeInstanceOf(ShouldQueue::class)
        ->toBeInstanceOf(ShouldBeEncrypted::class)
        ->and($notification->toMail($user)->subject)->toContain('パスワードの再設定')
        ->and($notification->toMail($user)->render()->toHtml())->toContain('secret-token')->not->toContain('Reset Password');

    config(['queue.default' => 'database']);
    $this->post(route('password.email'), ['email' => $user->email]);
    expect(DB::table('jobs')->count())->toBe(1);
});

test('権限がないときの画面は、日本語で表示する', function () {
    $this->actingAs(User::factory()->create())->get(route('staff.index'))
        ->assertForbidden()->assertSee('あなたのアカウントでは、この操作はできません。');
});
