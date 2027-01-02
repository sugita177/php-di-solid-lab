<?php

declare(strict_types=1);

namespace App\Chapter04\PartC;

/**
 * 可変な割引率を持つ計算クラス（フック乱用の再現用）。
 */
final class ConfigurablePriceCalculator implements PriceCalculatorInterface
{
    private float $discountRate = 0.0;

    public function setDiscountRate(float $discountRate): void
    {
        $this->discountRate = $discountRate;
    }

    public function calculate(int $amount): int
    {
        return (int) round($amount * (1.0 - $this->discountRate));
    }
}
