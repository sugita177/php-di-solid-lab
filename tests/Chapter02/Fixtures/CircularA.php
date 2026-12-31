<?php

declare(strict_types=1);

namespace Tests\Chapter02\Fixtures;

final readonly class CircularA
{
    public function __construct(
        public CircularB $b,
    ) {
    }
}
