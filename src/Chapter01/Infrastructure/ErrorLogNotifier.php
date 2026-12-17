<?php

declare(strict_types=1);

namespace App\Chapter01\Infrastructure;

use App\Chapter01\Contract\NotifierInterface;
use App\Chapter01\Domain\ReportDestination;
use App\Chapter01\Domain\SalesReport;
use LogicException;

/**
 * エラーログ（error_log）へレポート生成完了を出力する通知実装。
 */
final class ErrorLogNotifier implements NotifierInterface
{
    public function notifyReportGenerated(SalesReport $report, ReportDestination $destination): void
    {
        // TODO: 通知メッセージを組み立てて error_log() へ出力する
        throw new LogicException('TODO: implement ErrorLogNotifier::notifyReportGenerated()');
    }
}
