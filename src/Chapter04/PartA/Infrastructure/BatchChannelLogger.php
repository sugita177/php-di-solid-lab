<?php

declare(strict_types=1);

namespace App\Chapter04\PartA\Infrastructure;

use App\Chapter04\PartA\Contract\ChannelLoggerInterface;

final class BatchChannelLogger implements ChannelLoggerInterface
{
    /** @var list<string> */
    private array $messages = [];

    public function log(string $message): void
    {
        $this->messages[] = '[batch] ' . $message;
    }

    public function channel(): string
    {
        return 'batch';
    }

    /** @return list<string> */
    public function messages(): array
    {
        return $this->messages;
    }
}
