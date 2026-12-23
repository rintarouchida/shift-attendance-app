<?php

namespace App\Support;

/** 1回の勤務の内訳（分）。regular と night は、休憩を引いたあとの値。 */
readonly class WorkTime
{
    public function __construct(
        public int $span,
        public int $break,
        public int $regular,
        public int $night,
    ) {}

    /** 実働時間（分）。 */
    public function worked(): int
    {
        return $this->regular + $this->night;
    }
}
