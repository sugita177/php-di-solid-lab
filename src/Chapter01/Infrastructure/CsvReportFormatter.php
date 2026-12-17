<?php

declare(strict_types=1);

namespace App\Chapter01\Infrastructure;

use App\Chapter01\Contract\ReportFormatterInterface;
use App\Chapter01\Domain\SalesReport;

/**
 * 売上レポートを CSV 形式へ整形するフォーマッター。
 *
 * - ヘッダ行: `category,amount`
 * - 各カテゴリ行: `{category},{total}`
 * - 集計行: `SUBTOTAL,{subtotal}`, `TAX,{tax}`, `GRAND_TOTAL,{grandTotal}`
 * - 末尾改行あり
 */
final class CsvReportFormatter implements ReportFormatterInterface
{
    public function format(SalesReport $report): string
    {
        $lines = ["category,amount"];
        foreach ($report->byCategory as $category => $total) {
            $lines[] = sprintf('%s,%d', $category, $total);
        }
        $lines[] = sprintf('SUBTOTAL,%d', $report->subtotal);
        $lines[] = sprintf('TAX,%d', $report->tax);
        $lines[] = sprintf('GRAND_TOTAL,%d', $report->grandTotal);
        return implode("\n", $lines) . "\n";
    }

    public function extension(): string
    {
        return 'csv';
    }
}
