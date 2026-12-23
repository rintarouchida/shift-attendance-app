<?php

namespace App\Console\Commands;

use App\Services\LogArchiver;
use Illuminate\Console\Command;

class ArchiveLogs extends Command
{
    protected $signature = 'logs:archive';

    protected $description = '1か月を過ぎたログを圧縮し、12か月を過ぎた圧縮ファイルを削除する';

    public function handle(LogArchiver $archiver): int
    {
        $result = $archiver->run(storage_path('logs'));
        $this->info("圧縮：{$result['compressed']}件、削除：{$result['deleted']}件");

        if ($result['failed'] !== []) {
            $this->error('失敗：'.implode('、', $result['failed']));

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
