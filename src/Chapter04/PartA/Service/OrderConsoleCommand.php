<?php

declare(strict_types=1);

namespace App\Chapter04\PartA\Service;

use App\Chapter04\PartA\Contract\ChannelLoggerInterface;

/**
 * Laravel のコンソールコマンド（handle() へのメソッドインジェクション）を模したクラス。
 */
final class OrderConsoleCommand
{
    public function handle(ChannelLoggerInterface $logger, string $targetDate): string
    {
        $logger->log('Processed orders for ' . $targetDate);

        return sprintf('%s:%s', $logger->channel(), $targetDate);
    }
}
