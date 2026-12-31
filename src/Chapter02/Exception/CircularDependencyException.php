<?php

declare(strict_types=1);

namespace App\Chapter02\Exception;

/**
 * A -> B -> A のような循環参照を検知したときに送出される例外。
 */
final class CircularDependencyException extends ContainerException
{
    /**
     * @param list<string> $stack
     */
    public static function fromStack(array $stack, string $target): self
    {
        $chain = implode(' -> ', [...$stack, $target]);

        return new self(sprintf('Circular dependency detected: %s', $chain));
    }
}
