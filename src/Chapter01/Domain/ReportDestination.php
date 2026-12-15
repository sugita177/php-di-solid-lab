<?php

declare(strict_types=1);

namespace App\Chapter01\Domain;

use InvalidArgumentException;

final readonly class ReportDestination
{
    public function __construct(
        public string $value
    ) {
        if (trim($value) === '') {
            throw new InvalidArgumentException('レポートの宛先は空文字列にできません。');
        }
    }
}