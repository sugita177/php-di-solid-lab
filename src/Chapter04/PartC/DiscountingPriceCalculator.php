<?php

declare(strict_types=1);

namespace App\Chapter04\PartC;

use LogicException;

/**
 * Decorator パターンによる明示的な割引ラッパー。
 *
 * `resolving` フックで暗黙的に状態を変えるのではなく、
 * 内側の PriceCalculatorInterface をコンストラクタで受け取り、明示的に振る舞いを拡張します。
 *
 * calculate() を実装してください（$this->inner->calculate($amount) に割引率を適用する）。
 */
final readonly class DiscountingPriceCalculator implements PriceCalculatorInterface
{
    public function __construct(
        private PriceCalculatorInterface $inner,
        private float $discountRate,
    ) {
    }

    public function calculate(int $amount): int
    {
        // 内側の計算結果に対して (1.0 - $this->discountRate) を掛けて (int) round(...) で返す
        return (int) round($this->inner->calculate($amount) * (1.0 - $this->discountRate));
    }
}
