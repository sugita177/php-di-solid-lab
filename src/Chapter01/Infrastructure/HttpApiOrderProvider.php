<?php

declare(strict_types=1);

namespace App\Chapter01\Infrastructure;

use App\Chapter01\Contract\OrderProviderInterface;
use App\Chapter01\Domain\Order;
use LogicException;

/**
 * 外部 HTTP API から注文データを取得するプロバイダ実装。
 *
 * TODO: 以下を考えて実装してください。
 * - `getenv()` をクラス内で直接呼ばず、`$baseUrl` と `$apiToken` をコンストラクタで受け取ります。
 * - 外部 API の生 JSON を `Order` 値オブジェクトの配列（`list<Order>`）へ変換する責務（腐敗防止層）を担います。
 * - 未知の `status` が返ってきたとき、`OrderStatus::tryFrom()` でスキップするか、`from()` で例外にするか決めましょう。
 */
final readonly class HttpApiOrderProvider implements OrderProviderInterface
{
    public function __construct(
        private string $baseUrl,
        private string $apiToken,
    ) {
    }

    /** @return list<Order> */
    public function getByMonth(string $yearMonth): array
    {
        // TODO: HTTP GET で取得し、JSON をデコードして list<Order> にマッピングする
        throw new LogicException('TODO: implement HttpApiOrderProvider::getByMonth()');
    }
}
