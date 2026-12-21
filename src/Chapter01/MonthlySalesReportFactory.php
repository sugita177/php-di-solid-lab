<?php

declare(strict_types=1);

namespace App\Chapter01;

use App\Chapter01\Application\MonthlySalesReportGenerator;
use App\Chapter01\Contract\ReportFormatterInterface;
use App\Chapter01\Domain\SalesReportCalculator;
use App\Chapter01\Infrastructure\CsvReportFormatter;
use App\Chapter01\Infrastructure\ErrorLogNotifier;
use App\Chapter01\Infrastructure\HttpApiOrderProvider;
use App\Chapter01\Infrastructure\JsonReportFormatter;
use App\Chapter01\Infrastructure\LocalFileReportStorage;
use App\Chapter01\Infrastructure\SystemClock;
use App\Chapter01\Infrastructure\WebhookNotifier;
use InvalidArgumentException;

/**
 * 第1章のコンポジションルート（手動 DI の組み立て場所）。
 *
 * DI コンテナを使わない Pure PHP では、このようにアプリケーションの境界（ファクトリ / エントリーポイント）で
 * 設定値と依存オブジェクトを手動で `new` して組み立てます。
 */
final class MonthlySalesReportFactory
{
    public function createGenerator(
        string $apiBaseUrl,
        string $apiToken,
        string $outputDirectory,
        string $notifyChannel,
        string $webhookUrl = '',
    ): MonthlySalesReportGenerator {
        // 各具象クラスを組み立てて MonthlySalesReportGenerator を返す
        $orderProvider = new HttpApiOrderProvider($apiBaseUrl, $apiToken);
        $calculator = new SalesReportCalculator();
        $storage = new LocalFileReportStorage($outputDirectory);
        $notifier = match ($notifyChannel)
        {
            'webhook' => new WebhookNotifier($webhookUrl),
            'log' => new ErrorLogNotifier(),
            default => throw new InvalidArgumentException(
                sprintf('Unsupported notification channel: %s', $notifyChannel)
            )
        };
        $clock = new SystemClock();
        
        return new MonthlySalesReportGenerator(
            $orderProvider, $calculator, $storage, $notifier, $clock
        );
    }

    public function createFormatter(string $format): ReportFormatterInterface
    {
        // 'csv' / 'json' に応じたフォーマッターを返し、未知の形式なら InvalidArgumentException を投げる
        $formatter = match ($format)
        {
            'csv' => new CsvReportFormatter(),
            'json' => new JsonReportFormatter(),
            default => throw new InvalidArgumentException(
                sprintf('Unsupported format: %s', $format)
            )
        };
        return $formatter;
    }
}
