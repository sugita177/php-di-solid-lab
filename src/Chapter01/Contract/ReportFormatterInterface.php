<?php

declare(strict_types=1);

namespace App\Chapter01\Contract;

use App\Chapter01\Domain\SalesReport;

/**
 * 集計結果を特定のフォーマット（CSV / JSON など）へ整形するインターフェース（OCP / ISP）。
 */
interface ReportFormatterInterface
{
    /**
     * @return string 整形済みのレポート本文
     */
    public function format(SalesReport $report): string;

    public function extension(): string;
}
