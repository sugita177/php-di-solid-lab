<?php

declare(strict_types=1);

namespace App\Chapter01\Infrastructure;

use App\Chapter01\Contract\ClockInterface;
use DateTimeImmutable;
use LogicException;

/**
 * システムの現在時刻を返す本番用 Clock 実装。
 */
final class SystemClock implements ClockInterface
{
    public function now(): DateTimeImmutable
    {
        // TODO: 現在の DateTimeImmutable を返す
        throw new LogicException('TODO: implement SystemClock::now()');
    }
}
