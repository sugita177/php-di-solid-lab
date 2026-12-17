<?php

declare(strict_types=1);

namespace App\Chapter01\Infrastructure;

use App\Chapter01\Contract\NotifierInterface;
use App\Chapter01\Domain\ReportDestination;
use App\Chapter01\Domain\SalesReport;
use LogicException;

/**
 * Webhook（HTTP POST）でレポート生成完了を通知する実装。
 *
 * TODO:
 * - `$webhookUrl` はコンストラクタで受け取る。
 * - `SalesReport` と `ReportDestination` から通知メッセージを組み立て、JSON で POST 送信する。
 */
final readonly class WebhookNotifier implements NotifierInterface
{
    public function __construct(
        private string $webhookUrl,
    ) {
    }

    public function notifyReportGenerated(SalesReport $report, ReportDestination $destination): void
    {
        // TODO: Webhook への POST 送信を実装する
        throw new LogicException('TODO: implement WebhookNotifier::notifyReportGenerated()');
    }
}
