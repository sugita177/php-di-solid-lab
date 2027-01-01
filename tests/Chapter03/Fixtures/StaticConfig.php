<?php

declare(strict_types=1);

namespace Tests\Chapter03\Fixtures;

final readonly class StaticConfig implements ConfigInterface
{
    public function __construct(
        private string $environment,
    ) {
    }

    public function env(): string
    {
        return $this->environment;
    }
}
