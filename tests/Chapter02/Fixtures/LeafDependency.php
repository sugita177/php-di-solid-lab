<?php

declare(strict_types=1);

namespace Tests\Chapter02\Fixtures;

final class LeafDependency
{
    public function tag(): string
    {
        return 'leaf';
    }
}
