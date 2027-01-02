<?php

declare(strict_types=1);

namespace App\Chapter04\PartC;

interface PriceCalculatorInterface
{
    public function calculate(int $amount): int;
}
