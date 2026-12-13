<?php

declare(strict_types=1);

namespace Tests\Chapter01;

use App\Chapter01\Domain\Order;
use App\Chapter01\Domain\OrderStatus;
use PHPUnit\Framework\TestCase;
use App\Chapter01\Domain\SalesReportCalculator;

/**
 * SalesReportCalculator の単体テスト。
 *
 * - `completed` 以外のステータス（cancelled, pending 等）が除外されること
 * - VIP かつ 10,000円以上の注文に 10% 割引が適用されること
 * - VIP でも 9,999円以下の注文には割引が適用されないこと（境界値テスト）
 * - 非 VIP かつ 10,000円以上の注文には割引が適用されないこと
 * - 消費税（10%）の端数が切り捨てられること
 * - カテゴリ別集計が正しく合算されること
 * - 対象注文が 0 件の場合でも安全に 0 集計が返ること
 */
final class SalesReportCalculatorTest extends TestCase
{
    public function testReturnsZeroSummaryWhenNoOrders(): void
    {
        // Arrange
        $calculator = new SalesReportCalculator();

        // Act
        $report = $calculator->calculate('2026-12', []);

        // Assert
        self::assertSame('2026-12', $report->yearMonth);
        self::assertSame(0, $report->orderCount);
        self::assertSame(0, $report->subtotal);
        self::assertSame(0, $report->tax);
        self::assertSame(0, $report->grandTotal);
        self::assertSame([], $report->byCategory);
    }

    public function testExcludesNonCompletedOrders(): void
    {
        $calculator = new SalesReportCalculator();
        $orders = [
            new Order(OrderStatus::Cancelled, 100, false, 'cat-1'),
            new Order(OrderStatus::Completed, 110, false, 'cat-2'),
            new Order(OrderStatus::Pending, 120, false, 'cat-3'),
        ];

        $report = $calculator->calculate('2026-12', $orders);

        self::assertSame('2026-12', $report->yearMonth);
        self::assertSame(1, $report->orderCount);
        self::assertSame(110, $report->subtotal);
        self::assertSame(11, $report->tax);
        self::assertSame(121, $report->grandTotal);
        self::assertSame(['cat-2' => 110], $report->byCategory);
    }

    public function testAppliesVipDiscountAtOrAboveThreshold(): void
    {
        // VIP かつ 10,000円以上の Completed 注文で 10% 割引後の金額・税・合計を検証する
        $calculator = new SalesReportCalculator();
        $orders = [
            new Order(OrderStatus::Completed, 11000, false, 'cat-1'),
            new Order(OrderStatus::Completed, 10000, true, 'cat-2'),
        ];

        $report = $calculator->calculate('2026-12', $orders);

        self::assertSame('2026-12', $report->yearMonth);
        self::assertSame(2, $report->orderCount);
        self::assertSame(20000, $report->subtotal);// 11000 + 9000
        self::assertSame(2000, $report->tax);
        self::assertSame(22000, $report->grandTotal);
        self::assertSame(['cat-1' => 11000, 'cat-2' => 9000], $report->byCategory);
    }

    public function testDoesNotApplyVipDiscountBelowThreshold(): void
    {
        // VIP でも 9,999円の Completed 注文には割引が適用されないこと（境界値）を検証する
        $calculator = new SalesReportCalculator();
        $orders = [
            new Order(OrderStatus::Completed, 9999, true, 'cat-1'),
        ];

        $report = $calculator->calculate('2026-12', $orders);

        self::assertSame('2026-12', $report->yearMonth);
        self::assertSame(1, $report->orderCount);
        self::assertSame(9999, $report->subtotal);
        self::assertSame(999, $report->tax);
        self::assertSame(10998, $report->grandTotal);
        self::assertSame(['cat-1' => 9999], $report->byCategory);
    }

    public function testDoesNotApplyDiscountToNonVipOrders(): void
    {
        // 非 VIP かつ 10,000円以上の Completed 注文には割引が適用されないことを検証する
        $calculator = new SalesReportCalculator();
        $orders = [
            new Order(OrderStatus::Completed, 10000, false, 'cat-1'),
        ];

        $report = $calculator->calculate('2026-12', $orders);

        self::assertSame('2026-12', $report->yearMonth);
        self::assertSame(1, $report->orderCount);
        self::assertSame(10000, $report->subtotal);
        self::assertSame(1000, $report->tax);
        self::assertSame(11000, $report->grandTotal);
        self::assertSame(['cat-1' => 10000], $report->byCategory);
    }

    public function testFloorsTaxAmount(): void
    {
        // 税額計算（10%）で小数点以下が発生する場合に切り捨てられることを検証する（例: 小計 105 -> 税 10）
        $calculator = new SalesReportCalculator();
        $orders = [
            new Order(OrderStatus::Completed, 9998, false, 'cat-1'),
        ];

        $report = $calculator->calculate('2026-12', $orders);

        self::assertSame('2026-12', $report->yearMonth);
        self::assertSame(1, $report->orderCount);
        self::assertSame(9998, $report->subtotal);
        self::assertSame(999, $report->tax);
        self::assertSame(10997, $report->grandTotal);
        self::assertSame(['cat-1' => 9998], $report->byCategory);
    }

    public function testAggregatesAmountsByCategory(): void
    {
        // 同一カテゴリの複数注文（VIP割引適用あり/なし混在）が正しく合算されることを検証する
        $calculator = new SalesReportCalculator();
        $orders = [
            new Order(OrderStatus::Completed, 11000, false, 'cat-1'),
            new Order(OrderStatus::Completed, 10000, true, 'cat-1'),
        ];

        $report = $calculator->calculate('2026-12', $orders);

        self::assertSame('2026-12', $report->yearMonth);
        self::assertSame(2, $report->orderCount);
        self::assertSame(20000, $report->subtotal);// 11000 + 9000
        self::assertSame(2000, $report->tax);
        self::assertSame(22000, $report->grandTotal);
        self::assertSame(['cat-1' => 20000], $report->byCategory);
    }
}
