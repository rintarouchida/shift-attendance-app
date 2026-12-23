<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Throwable;

/** 古いログを圧縮し、保管期間を過ぎた圧縮ファイルを削除する。 */
class LogArchiver
{
    private const COMPRESS_AFTER_MONTHS = 1;

    private const KEEP_ARCHIVE_MONTHS = 12;

    /** @return array{compressed: int, deleted: int, failed: list<string>} */
    public function run(string $directory): array
    {
        $result = ['compressed' => 0, 'deleted' => 0, 'failed' => []];
        $compressBefore = CarbonImmutable::today()->subMonthsNoOverflow(self::COMPRESS_AFTER_MONTHS);
        $deleteBefore = CarbonImmutable::today()->subMonthsNoOverflow(self::KEEP_ARCHIVE_MONTHS);

        // 先に削除し、いま圧縮したファイルは対象にしない
        foreach (File::glob($directory.'/*.log.gz') as $path) {
            // 圧縮ファイルの更新日時は、圧縮した日時になる
            if ($this->modifiedAt($path) < $deleteBefore) {
                File::delete($path) ? $result['deleted']++ : $result['failed'][] = basename($path);
            }
        }

        foreach (File::glob($directory.'/*.log') as $path) {
            if ($this->loggedAt($path) >= $compressBefore) {
                continue;
            }

            try {
                $this->compress($path);
                $result['compressed']++;
            } catch (Throwable $e) {
                // 1つの失敗で、ほかのファイルの処理を止めない
                report($e);
                $result['failed'][] = basename($path);
            }
        }

        return $result;
    }

    /** ファイルの作成日時は環境によって取れないため、名前の日付を使う。日付がなければ、最後に書き込んだ日時を使う。 */
    private function loggedAt(string $path): CarbonImmutable
    {
        if (preg_match('/-(\d{4})-(\d{2})-(\d{2})\.log$/', $path, $m) === 1 && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return CarbonImmutable::create((int) $m[1], (int) $m[2], (int) $m[3]);
        }

        return $this->modifiedAt($path);
    }

    private function modifiedAt(string $path): CarbonImmutable
    {
        return CarbonImmutable::createFromTimestamp(File::lastModified($path), config('app.timezone'));
    }

    /** 展開した内容が元と同じことを確かめてから、元のファイルを消す。 */
    private function compress(string $path): void
    {
        $temporary = $path.'.gz.tmp';

        try {
            $source = fopen($path, 'rb');
            $target = gzopen($temporary, 'wb9');

            if ($source === false || $target === false) {
                throw new RuntimeException("ログを開けません：{$path}");
            }

            stream_copy_to_stream($source, $target);
            fclose($source);
            gzclose($target);

            if (hash_file('sha256', 'compress.zlib://'.$temporary) !== hash_file('sha256', $path)) {
                throw new RuntimeException("圧縮した内容が元のログと一致しません：{$path}");
            }

            touch($temporary, now()->getTimestamp());

            if (! rename($temporary, $this->archivePath($path)) || ! unlink($path)) {
                throw new RuntimeException("ログを置き換えられません：{$path}");
            }
        } finally {
            File::delete($temporary);
        }
    }

    /** 同じ名前の圧縮ファイルがあれば、上書きせずに番号を付ける。 */
    private function archivePath(string $path): string
    {
        $archive = $path.'.gz';

        for ($n = 1; File::exists($archive); $n++) {
            $archive = substr($path, 0, -strlen('.log')).".{$n}.log.gz";
        }

        return $archive;
    }
}
