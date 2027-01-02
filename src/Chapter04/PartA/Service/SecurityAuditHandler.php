<?php

declare(strict_types=1);

namespace App\Chapter04\PartA\Service;

use App\Chapter04\PartA\Contract\ChannelLoggerInterface;

/**
 * コンテキストバインディング検証用のセキュリティ監査クラス。
 */
final readonly class SecurityAuditHandler
{
    public function __construct(
        private ChannelLoggerInterface $logger,
    ) {
    }

    public function audit(string $actor): string
    {
        $this->logger->log('Security check for: ' . $actor);

        return $this->logger->channel();
    }
}
