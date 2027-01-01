<?php

use App\Models\User;

/** サブフォルダ（/shift-attendance）で公開しているときのリクエストにする。 */
const SUBDIRECTORY = ['SCRIPT_NAME' => '/shift-attendance/index.php', 'SCRIPT_FILENAME' => '/www/shift-attendance/index.php'];

test('サブフォルダで公開しても、転送先にサブフォルダが付く', function (string $from, string $to) {
    $this->actingAs(User::factory()->create())
        ->call('GET', $from, server: SUBDIRECTORY)
        ->assertRedirect($to);
})->with([
    'トップ' => ['http://localhost/shift-attendance/index.php/', 'http://localhost/shift-attendance/index.php/dashboard'],
    '設定' => ['http://localhost/shift-attendance/settings', 'http://localhost/shift-attendance/settings/profile'],
]);
