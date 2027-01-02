<?php

declare(strict_types=1);

namespace App\Chapter04\PartA\Service;

use App\Chapter04\PartA\Contract\ChannelLoggerInterface;

/**
 * コンテキストバインディング検証用のバッチ処理クラス。
 */
final readonly class BatchImportHandler
{
    public function __construct(
        private ChannelLoggerInterface $logger,
    ) {
    }

    public function run(string $batchId): string
    {
        $this->logger->log('Import started: ' . $batchId);

        return $this->logger->channel();
    }
}
