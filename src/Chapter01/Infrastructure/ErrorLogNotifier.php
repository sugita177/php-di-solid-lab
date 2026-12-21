<?php

declare(strict_types=1);

namespace App\Chapter01\Infrastructure;

use App\Chapter01\Contract\NotifierInterface;
use App\Chapter01\Domain\ReportDestination;
use App\Chapter01\Domain\SalesReport;

/**
 * エラーログ（error_log）へレポート生成完了を出力する通知実装。
 */
final class ErrorLogNotifier implements NotifierInterface
{
    public function notifyReportGenerated(SalesReport $report, ReportDestination $destination): void
    {
        // 通知メッセージを組み立てて error_log() へ出力する
        $message = sprintf(
            '[%s] Monthly sales report generated: orders=%d, grandTotal=%d, file=%s',
            $report->yearMonth,
            $report->orderCount,
            $report->grandTotal,
            $destination->value,
        );
        error_log($message);
    }
}
