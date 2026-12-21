<?php

declare(strict_types=1);

namespace Tests\Chapter01;

use App\Chapter01\Domain\SalesReport;
use App\Chapter01\Infrastructure\CsvReportFormatter;
use App\Chapter01\Infrastructure\JsonReportFormatter;
use PHPUnit\Framework\TestCase;

/**
 * CsvReportFormatter / JsonReportFormatter の単体テスト。
 */
final class ReportFormattersTest extends TestCase
{
    public function testCsvFormatterFormatsSalesReportAndReturnsExtension(): void
    {
        // 1. Arrange:
        //    - サンプルの SalesReport（例: 2026-12, 2件, 小計 20000, 税 2000, 合計 22000, byCategory: ['books' => 11000, 'music' => 9000]）を用意
        //    - new CsvReportFormatter() を生成
        // 2. Act:
        //    - $formatter->format($report) と $formatter->extension() を呼ぶ
        // 3. Assert:
        //    - extension() が 'csv' であること
        //    - format() の結果が "category,amount\nbooks,11000\nmusic,9000\nSUBTOTAL,20000\nTAX,2000\nGRAND_TOTAL,22000\n" と一致すること
        $report = new SalesReport('2026-12', 2, 20_000, 2_000, 22_000, ['books' => 11_000, 'music' => 9_000]);
        $formatter = new CsvReportFormatter();

        $extension = $formatter->extension();
        $result = $formatter->format($report);

        self::assertSame('csv', $extension);
        self::assertSame("category,amount\nbooks,11000\nmusic,9000\nSUBTOTAL,20000\nTAX,2000\nGRAND_TOTAL,22000\n", $result);
    }

    public function testCsvFormatterHandlesEmptyCategories(): void
    {
        // byCategory が空 []（注文件数 0, 各金額 0）の SalesReport でも
        // ヘッダと SUBTOTAL/TAX/GRAND_TOTAL のみが正しく出力されることを検証する
        $report = new SalesReport('2026-12', 2, 0, 0, 0, []);
        $formatter = new CsvReportFormatter();

        $result = $formatter->format($report);

        self::assertSame("category,amount\nSUBTOTAL,0\nTAX,0\nGRAND_TOTAL,0\n", $result);
    }

    public function testJsonFormatterFormatsSalesReportAndReturnsExtension(): void
    {
        // 1. Arrange:
        //    - サンプルの SalesReport と new JsonReportFormatter() を用意
        // 2. Act:
        //    - $formatter->format($report) と $formatter->extension() を呼ぶ
        // 3. Assert:
        //    - extension() が 'json' であること
        //    - json_decode($json, true, 512, JSON_THROW_ON_ERROR) の結果が
        //      ['month' => ..., 'orderCount' => ..., 'subtotal' => ..., 'tax' => ..., 'grandTotal' => ..., 'byCategory' => ...]
        //      と一致すること（空白やインデントの細部に依存せずデータ構造で検証）
        $report = new SalesReport('2026-12', 2, 20_000, 2_000, 22_000, ['books' => 11_000, 'music' => 9_000]);
        $formatter = new JsonReportFormatter();

        $extension = $formatter->extension();
        $json = $formatter->format($report);

        self::assertSame('json', $extension);
        self::assertSame(
            [
                'month' => '2026-12',
                'orderCount' => 2,
                'subtotal' => 20_000,
                'tax' => 2_000,
                'grandTotal' => 22_000,
                'byCategory' => [
                    'books' => 11_000,
                    'music' => 9_000,
                ],
            ],
            json_decode($json, true, 512, JSON_THROW_ON_ERROR),
        );
    }
}
