<?php

declare(strict_types=1);

namespace App\Chapter01\Infrastructure;

use App\Chapter01\Contract\NotifierInterface;
use App\Chapter01\Domain\ReportDestination;
use App\Chapter01\Domain\SalesReport;
use InvalidArgumentException;
use RuntimeException;

/**
 * Webhook（HTTP POST）でレポート生成完了を通知する実装。
 */
final readonly class WebhookNotifier implements NotifierInterface
{
    public function __construct(
        private string $webhookUrl,
    ) {
        if (trim($this->webhookUrl) === '') {
            throw new InvalidArgumentException('Webhook URL cannot be empty.');
        }
    }

    public function notifyReportGenerated(SalesReport $report, ReportDestination $destination): void
    {
        // Webhook への POST 送信を実装する
        $message = sprintf(
            '[%s] Monthly sales report generated: orders=%d, grandTotal=%d, file=%s',
            $report->yearMonth,
            $report->orderCount,
            $report->grandTotal,
            $destination->value,
        );

        $webhookPayload = json_encode(['text' => $message], JSON_THROW_ON_ERROR);
        $webhookContext = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\n",
                'content' => $webhookPayload,
                'timeout' => 5,
            ],
        ]);
        $sent = @file_get_contents($this->webhookUrl, false, $webhookContext);
        if ($sent === false) {
            throw new RuntimeException('Failed to send webhook notification.');
        }
    }
}
