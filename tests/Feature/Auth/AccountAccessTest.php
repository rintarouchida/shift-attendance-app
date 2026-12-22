<?php

use App\Models\User;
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
        ->assertTooManyRequests();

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
