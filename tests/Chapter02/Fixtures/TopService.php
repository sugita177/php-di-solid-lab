<?php

declare(strict_types=1);

namespace Tests\Chapter02\Fixtures;

final readonly class TopService
{
    public function __construct(
        public MidDependency $mid,
    ) {
    }
}
