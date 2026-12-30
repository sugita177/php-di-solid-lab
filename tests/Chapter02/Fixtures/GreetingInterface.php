<?php

declare(strict_types=1);

namespace Tests\Chapter02\Fixtures;

interface GreetingInterface
{
    public function greet(string $name): string;
}
