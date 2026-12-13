<?php

declare(strict_types=1);

namespace App\Chapter01\Domain;

use InvalidArgumentException;

/**
 * 1件の注文を表す不変オブジェクト（DTO / 値オブジェクト）。
 */
final readonly class Order
{
    public function __construct(
        public OrderStatus $status,
        public int $amount,
        public bool $isVip,
        public string $category)
    {
        if ($amount < 0) {
            throw new InvalidArgumentException(
                sprintf('Order amount must be non-negative, got %d.', $amount)
            );
        }
    }

    public function isCompleted(): bool {
        return $this->status === OrderStatus::Completed;
    }
}
