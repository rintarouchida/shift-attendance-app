<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('本人がPINを変更できる', function () {
    $user = User::factory()->create(['pin_hash' => '1234']);
    $this->actingAs($user)->get(route('pin.edit'))->assertOk();

    $this->put(route('pin.update'), ['current_password' => 'password', 'pin' => '0987', 'pin_confirmation' => '0987'])
        ->assertSessionHasNoErrors();

    expect(Hash::check('0987', $user->refresh()->pin_hash))->toBeTrue();
});

test('不正なPINとパスワードの誤りでは変更できない', function (array $input, string $field) {
    $user = User::factory()->create(['pin_hash' => '1234']);

    $this->actingAs($user)
        ->put(route('pin.update'), [...['current_password' => 'password', 'pin' => '0987', 'pin_confirmation' => '0987'], ...$input])
        ->assertSessionHasErrors($field);

    expect(Hash::check('1234', $user->refresh()->pin_hash))->toBeTrue();
})->with([
    '3桁' => [['pin' => '123', 'pin_confirmation' => '123'], 'pin'],
    '数字以外' => [['pin' => '12a4', 'pin_confirmation' => '12a4'], 'pin'],
    '確認の不一致' => [['pin_confirmation' => '1111'], 'pin'],
    'パスワードの誤り' => [['current_password' => 'wrong'], 'current_password'],
]);
