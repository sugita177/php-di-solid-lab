<?php

declare(strict_types=1);

namespace App\Chapter01\Legacy;

use DateTimeImmutable;
use RuntimeException;

/**
 * 第1章リファクタリング対象のレガシー風サンプルコード。
 *
 * 業務ロジック・外部API取得・ファイル出力・通知が1クラスに密結合している。
 */
final class MonthlySalesReportService
{
    private const string API_BASE_URL = 'https://api.example.invalid/v1/orders';
    private const string WEBHOOK_URL = 'https://hooks.example.invalid/services/sales-report';
    private const float TAX_RATE = 0.10;
    private const int VIP_DISCOUNT_THRESHOLD = 10000;
    private const float VIP_DISCOUNT_RATE = 0.10;

    /**
     * 指定月の売上レポートを生成・保存し、完了通知を送信する。
     *
     * @return array{
     *     month: string,
     *     orderCount: int,
     *     subtotal: int,
     *     tax: int,
     *     grandTotal: int,
     *     byCategory: array<string, int>,
     *     outputPath: string
     * }
     */
    public function generateAndNotify(
        string $yearMonth,
        string $format = 'csv',
        string $notifyChannel = 'webhook',
    ): array {
        // 1. 外部APIから注文データを直接取得（環境変数・HTTP I/Oに密結合）
        $apiToken = getenv('SALES_API_TOKEN');
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => sprintf("Authorization: Bearer %s\r\nAccept: application/json\r\n", is_string($apiToken) ? $apiToken : ''),
                'timeout' => 5,
            ],
        ]);

        $rawJson = @file_get_contents(self::API_BASE_URL . '?month=' . urlencode($yearMonth), false, $context);
        if ($rawJson === false) {
            throw new RuntimeException('Failed to fetch orders from external API.');
        }

        $decoded = json_decode($rawJson, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('Invalid JSON response from external API.');
        }

        // 2. 業務ロジック（フィルタリング・割引・税計算・カテゴリ別集計）
        $orderCount = 0;
        $subtotal = 0;
        /** @var array<string, int> $byCategory */
        $byCategory = [];

        foreach ($decoded as $row) {
            if (!is_array($row)) {
                continue;
            }

            $status = isset($row['status']) && is_string($row['status']) ? $row['status'] : '';
            if ($status !== 'completed') {
                continue;
            }

            $amount = isset($row['amount']) && is_int($row['amount']) ? $row['amount'] : 0;
            $isVip = isset($row['is_vip']) && $row['is_vip'] === true;
            $category = isset($row['category']) && is_string($row['category']) ? $row['category'] : 'uncategorized';

            if ($isVip && $amount >= self::VIP_DISCOUNT_THRESHOLD) {
                $amount = (int) round($amount * (1.0 - self::VIP_DISCOUNT_RATE));
            }

            $orderCount++;
            $subtotal += $amount;
            $byCategory[$category] = ($byCategory[$category] ?? 0) + $amount;
        }

        $tax = (int) floor($subtotal * self::TAX_RATE);
        $grandTotal = $subtotal + $tax;

        // 3. 現在時刻に直接依存したファイルパス生成と出力形式の条件分岐
        $timestamp = (new DateTimeImmutable())->format('Ymd_His');
        $outputDir = sys_get_temp_dir() . '/sales-reports';
        if (!is_dir($outputDir) && !mkdir($outputDir, 0775, true) && !is_dir($outputDir)) {
            throw new RuntimeException('Failed to create report output directory.');
        }

        if ($format === 'csv') {
            $outputPath = sprintf('%s/report_%s_%s.csv', $outputDir, $yearMonth, $timestamp);
            $lines = ["category,amount"];
            foreach ($byCategory as $category => $total) {
                $lines[] = sprintf('%s,%d', $category, $total);
            }
            $lines[] = sprintf('SUBTOTAL,%d', $subtotal);
            $lines[] = sprintf('TAX,%d', $tax);
            $lines[] = sprintf('GRAND_TOTAL,%d', $grandTotal);
            $written = file_put_contents($outputPath, implode("\n", $lines) . "\n");
            if ($written === false) {
                throw new RuntimeException('Failed to write CSV report.');
            }
        } elseif ($format === 'json') {
            $outputPath = sprintf('%s/report_%s_%s.json', $outputDir, $yearMonth, $timestamp);
            $payload = json_encode([
                'month' => $yearMonth,
                'orderCount' => $orderCount,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'grandTotal' => $grandTotal,
                'byCategory' => $byCategory,
            ], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);
            $written = file_put_contents($outputPath, $payload);
            if ($written === false) {
                throw new RuntimeException('Failed to write JSON report.');
            }
        } else {
            throw new RuntimeException(sprintf('Unsupported format: %s', $format));
        }

        // 4. 通知チャネルの条件分岐と外部送信
        $message = sprintf(
            '[%s] Monthly sales report generated: orders=%d, grandTotal=%d, file=%s',
            $yearMonth,
            $orderCount,
            $grandTotal,
            $outputPath,
        );

        if ($notifyChannel === 'webhook') {
            $webhookPayload = json_encode(['text' => $message], JSON_THROW_ON_ERROR);
            $webhookContext = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => "Content-Type: application/json\r\n",
                    'content' => $webhookPayload,
                    'timeout' => 5,
                ],
            ]);
            $sent = @file_get_contents(self::WEBHOOK_URL, false, $webhookContext);
            if ($sent === false) {
                throw new RuntimeException('Failed to send webhook notification.');
            }
        } elseif ($notifyChannel === 'log') {
            error_log($message);
        } else {
            throw new RuntimeException(sprintf('Unsupported notification channel: %s', $notifyChannel));
        }

        return [
            'month' => $yearMonth,
            'orderCount' => $orderCount,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'grandTotal' => $grandTotal,
            'byCategory' => $byCategory,
            'outputPath' => $outputPath,
        ];
    }
}
