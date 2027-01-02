<?php

declare(strict_types=1);

namespace App\Chapter04\PartA\Contract;

interface ChannelLoggerInterface
{
    public function log(string $message): void;

    public function channel(): string;
}
