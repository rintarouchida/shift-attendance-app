<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ResetDemo extends Command
{
    protected $signature = 'demo:reset';

    protected $description = 'デモ環境のデータを初期状態へ戻す（APP_DEMO=true のときだけ動く）';

    public function handle(): int
    {
        // 本物の店舗のデータを消さないための、最後の確認
        if (! config('app.demo')) {
            $this->error('APP_DEMO が true ではないため、何もしませんでした。');

            return self::FAILURE;
        }

        // 作り直しの途中を見せないよう、終わるまでメンテナンス画面にする
        $this->callSilently('down', ['--retry' => 60]);

        try {
            return $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
        } finally {
            $this->callSilently('up');
        }
    }
}
