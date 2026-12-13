<?php

declare(strict_types=1);

namespace App\Chapter01\Contract;

use DateTimeImmutable;

/**
 * 現在時刻の取得を抽象化するインターフェース。
 *
 * TODO: 以下を考えてメソッドを定義してください。
 * - `now(): DateTimeImmutable` を定義すると、本番ではシステム時計を返し、
 *   テストでは固定時刻を返す実装（FixedClock）を注入できるようになります。
 */
interface ClockInterface
{
    // TODO: 現在時刻を返すメソッドシグネチャを定義する
}
