<?php

declare(strict_types=1);

namespace App\Chapter01\Contract;

use App\Chapter01\Domain\ReportDestination;
use App\Chapter01\Domain\SalesReport;

/**
 * レポート生成完了の通知手段を抽象化するインターフェース（OCP / DIP）。
 */
interface NotifierInterface
{
    public function notifyReportGenerated(SalesReport $report, ReportDestination $destination): void;
}
