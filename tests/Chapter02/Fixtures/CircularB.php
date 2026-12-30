<?php

declare(strict_types=1);

namespace Tests\Chapter02\Fixtures;

final readonly class CircularB
{
    public function __construct(
        public CircularA $a,
    ) {
    }
}
