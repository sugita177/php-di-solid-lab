<?php

declare(strict_types=1);

namespace App\Chapter01\Contract;

use App\Chapter01\Domain\Order;

/**
 * 注文データの取得元を抽象化するインターフェース（DIP / ISP）。
 *
 * TODO: 以下を考えてメソッドを定義してください。
 * - 引数に何を受け取るか（例: 対象年月 `string $yearMonth`）。
 * - 戻り値の型は何にすべきか？
 *   外部APIの生JSONや連想配列ではなく、`list<Order>`（ドメインの型）を返すことで
 *   インフラの詳細がドメインへ漏れ出す（Leaky Abstraction）のを防げます。
 */
interface OrderProviderInterface
{
    // TODO: 注文一覧を取得するメソッドシグネチャを定義する
}
