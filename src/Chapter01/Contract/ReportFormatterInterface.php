<?php

declare(strict_types=1);

namespace App\Chapter01\Contract;

use App\Chapter01\Domain\SalesReport;

/**
 * 集計結果を特定のフォーマット（CSV / JSON など）へ整形するインターフェース（OCP / ISP）。
 */
interface ReportFormatterInterface
{
    // format メソッド（および必要なら拡張子取得メソッド）
    public function format(SalesReport $report): string;

    public function extension(): string;
}
