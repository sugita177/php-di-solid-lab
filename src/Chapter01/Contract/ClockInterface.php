<?php

declare(strict_types=1);

namespace App\Chapter01\Contract;

use DateTimeImmutable;

/**
 * 現在時刻の取得を抽象化するインターフェース。
 */
interface ClockInterface
{
    // 現在時刻を返すメソッド
    public function now(): DateTimeImmutable;
}
