<?php

use App\Models\PunchTerminal;
use App\Models\User;

test('オーナーが登録すると、端末用のCookieを発行してログアウトし、打刻画面へ移る', function () {
    $response = $this->actingAs(User::factory()->owner()->create())
        ->post(route('punch-terminals.store'), ['name' => 'レジ横'])->assertRedirect(route('punch.show'));
    $this->assertGuest();

    $cookie = $response->getCookie(PunchTerminal::COOKIE);
    $terminal = PunchTerminal::sole();
    expect($cookie->isHttpOnly())->toBeTrue()
        ->and($cookie->getSameSite())->toBe('strict')
        ->and($cookie->getExpiresTime())->toBeGreaterThan(now()->addYear()->getTimestamp())
        // DBにはハッシュだけを保存する
        ->and($terminal->token_hash)->toBe(hash('sha256', $cookie->getValue()))
        ->and($terminal->token_hash)->not->toBe($cookie->getValue());

    $this->withCookie(PunchTerminal::COOKIE, $cookie->getValue())->get(route('punch.show'))->assertOk();
});

test('登録済みの端末は、二重に登録できない', function () {
    $owner = User::factory()->owner()->create();
    PunchTerminal::create(['name' => 'レジ横', 'token_hash' => PunchTerminal::hashToken('t'), 'registered_by' => $owner->id]);

    $this->actingAs($owner)->withCookie(PunchTerminal::COOKIE, 't')
        ->post(route('punch-terminals.store'), ['name' => '別名'])->assertSessionHasErrors('name');
    expect(PunchTerminal::count())->toBe(1);
});

test('端末の登録と無効化は、オーナーだけができる', function () {
    $owner = User::factory()->owner()->create();
    $terminal = PunchTerminal::create(['name' => 'レジ横', 'token_hash' => 'secret-hash', 'registered_by' => $owner->id]);

    foreach (['manager', 'staff'] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]));
        $this->get(route('punch-terminals.index'))->assertForbidden();
        $this->post(route('punch-terminals.store'), ['name' => 'x'])->assertForbidden();
        $this->post(route('punch-terminals.revoke', $terminal))->assertForbidden();
    }
    expect($terminal->refresh()->revoked_at)->toBeNull();

    $this->actingAs($owner);
    $response = $this->get(route('punch-terminals.index'))->assertOk();
    expect(json_encode($response->inertiaProps('terminals')))->not->toContain('secret-hash');
    $this->post(route('punch-terminals.revoke', $terminal))->assertRedirect(route('punch-terminals.index'));
    expect($terminal->refresh()->revoked_at)->not->toBeNull();
    $this->post(route('punch-terminals.revoke', $terminal))->assertForbidden();
});
