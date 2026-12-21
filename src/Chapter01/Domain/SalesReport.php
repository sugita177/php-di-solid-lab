<?php

declare(strict_types=1);

namespace App\Chapter01\Domain;

use InvalidArgumentException;

/**
 * 月次売上レポートの集計結果を表す不変オブジェクト（DTO / 値オブジェクト）。
 *
 */
final readonly class SalesReport
{
    /**
     * @param array<string, int> $byCategory
     */
    public function __construct(
        public string $yearMonth,
        public int $orderCount,
        public int $subtotal,
        public int $tax,
        public int $grandTotal,
        public array $byCategory
    ) 
    {
        if (preg_match('/\A\d{4}-(0[1-9]|1[0-2])\z/', $yearMonth) !== 1) {
            throw new InvalidArgumentException(
                sprintf('Year-month must be in YYYY-MM format, got "%s".', $yearMonth)
            );
        }

        $shouldBeNonNegative = [
            'order count' => $orderCount,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'grand total' => $grandTotal
        ];

        foreach ($shouldBeNonNegative as $key => $val) {
            if ($val < 0) {
                throw new InvalidArgumentException(
                    sprintf('%s must be non-negative, got %d.', $key, $val)
                );
            }
        }

        foreach ($byCategory as $category => $amount) {
            if ($amount < 0) {
                throw new InvalidArgumentException(
                    sprintf('category amount (%s) must be non-negative, got %d.', $category, $amount)
                );
            }
        }
    }
}
