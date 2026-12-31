<?php

declare(strict_types=1);

namespace Tests\Chapter02\Fixtures;

final readonly class ServiceWithOptionalAndPrimitive
{
    public function __construct(
        public string $label,
        public ?GreetingInterface $greeting = null,
        public int $limit = 10,
    ) {
    }
}
