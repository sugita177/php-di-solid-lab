<?php

declare(strict_types=1);

namespace App\Chapter01\Infrastructure;

use App\Chapter01\Contract\ReportFormatterInterface;
use App\Chapter01\Domain\SalesReport;

/**
 * 売上レポートを JSON 形式へ整形するフォーマッター。
 *
 * - キー: `month`, `orderCount`, `subtotal`, `tax`, `grandTotal`, `byCategory`
 * - `json_encode(..., JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT)` を活用する
 */
final class JsonReportFormatter implements ReportFormatterInterface
{
    public function format(SalesReport $report): string
    {
        $payload = json_encode([
                'month' => $report->yearMonth,
                'orderCount' => $report->orderCount,
                'subtotal' => $report->subtotal,
                'tax' => $report->tax,
                'grandTotal' => $report->grandTotal,
                'byCategory' => $report->byCategory,
            ], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);
        return $payload;
    }

    public function extension(): string
    {
        return 'json';
    }
}
