<?php

declare(strict_types=1);

namespace Tests\Chapter02\Fixtures;

final class HelloGreeting implements GreetingInterface
{
    public function greet(string $name): string
    {
        return sprintf('Hello, %s', $name);
    }
}
