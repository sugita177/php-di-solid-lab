<?php

declare(strict_types=1);

namespace Tests\Chapter02\Fixtures;

final readonly class InvokableController
{
    public function __construct(
        private GreetingInterface $greeting,
    ) {
    }

    public function handle(LeafDependency $leaf, string $name, string $suffix = '!'): string
    {
        return sprintf('%s [%s]%s', $this->greeting->greet($name), $leaf->tag(), $suffix);
    }
}
