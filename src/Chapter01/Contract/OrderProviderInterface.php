<?php

declare(strict_types=1);

namespace App\Chapter01\Contract;

use App\Chapter01\Domain\Order;

/**
 * 注文データの取得元を抽象化するインターフェース（DIP / ISP）。
 */
interface OrderProviderInterface
{
    // 注文一覧を取得するメソッド
    /** @return list<Order> */
    public function getByMonth(string $yearMonth): array;
}
