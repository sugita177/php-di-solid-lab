<?php

declare(strict_types=1);

namespace App\Chapter01\Infrastructure;

use App\Chapter01\Contract\OrderProviderInterface;
use App\Chapter01\Domain\Order;
use App\Chapter01\Domain\OrderStatus;
use InvalidArgumentException;
use RuntimeException;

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
        if (trim($baseUrl) === '') {
            throw new InvalidArgumentException('baseUrl must not be empty.');
        }
    }

    /** @return list<Order> */
    public function getByMonth(string $yearMonth): array
    {
        //HTTP GET で取得し、JSON をデコードして list<Order> にマッピングする
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => sprintf("Authorization: Bearer %s\r\nAccept: application/json\r\n", $this->apiToken),
                'timeout' => 5,
            ],
        ]);

        $rawJson = @file_get_contents($this->baseUrl . '?month=' . urlencode($yearMonth), false, $context);
        if ($rawJson === false) {
            throw new RuntimeException('Failed to fetch orders from external API.');
        }

        $decoded = json_decode($rawJson, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Invalid JSON response from external API.');
        }

        /** @var list<Order> */
        $orders = [];

        foreach ($decoded as $row) {
            if (!is_array($row)) {
                continue;
            }
            $rawStatus = isset($row['status']) && is_string($row['status']) ? $row['status'] : '';
            $status = OrderStatus::from($rawStatus);
            $amount = isset($row['amount']) && is_int($row['amount']) ? $row['amount'] : 0;
            $isVip = isset($row['is_vip']) && $row['is_vip'] === true;
            $category = isset($row['category']) && is_string($row['category']) ? $row['category'] : 'uncategorized';

            $orders[] = new Order($status, $amount, $isVip, $category);
        }

        return $orders;
    }
}
