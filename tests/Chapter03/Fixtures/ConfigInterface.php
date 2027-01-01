<?php

declare(strict_types=1);

namespace Tests\Chapter03\Fixtures;

interface ConfigInterface
{
    public function env(): string;
}
