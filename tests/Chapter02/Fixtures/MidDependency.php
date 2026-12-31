<?php

declare(strict_types=1);

namespace Tests\Chapter02\Fixtures;

final readonly class MidDependency
{
    public function __construct(
        public LeafDependency $leaf,
    ) {
    }
}
