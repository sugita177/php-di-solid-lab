<?php

declare(strict_types=1);

namespace App\Chapter01\Domain;

use InvalidArgumentException;

/**
 * 売上レポートの業務ロジック（純粋な計算・集計）を担当するクラス。
 */
final class SalesReportCalculator
{
    private const float TAX_RATE = 0.10;
    private const float VIP_DISCOUNT_RATE = 0.10;
    private const int VIP_DISCOUNT_THRESHOLD = 10_000;

    /** @param array<Order> $orders */
    public function calculate(string $yearMonth, array $orders): SalesReport
    {
        $targetOrders = array_filter($orders, fn (Order $order) => $order->isCompleted());

        $orderCount = 0;
        $subtotal = 0;
        /** @var array<string, int> $byCategory */
        $byCategory = [];
        foreach ($targetOrders as $targetOrder) {
            $amount = $targetOrder->amount;
            if ($targetOrder->isVip && $targetOrder->amount >= self::VIP_DISCOUNT_THRESHOLD) {
                $amount = (int) round($targetOrder->amount * (1.0 - self::VIP_DISCOUNT_RATE));
            }

            $orderCount++;
            $subtotal += $amount;
            $byCategory[$targetOrder->category] = ($byCategory[$targetOrder->category] ?? 0) + $amount;
        }

        $tax = (int) floor($subtotal * self::TAX_RATE);
        $grandTotal = $subtotal + $tax;

        return new SalesReport($yearMonth, $orderCount, $subtotal, $tax, $grandTotal, $byCategory);
    }
}
