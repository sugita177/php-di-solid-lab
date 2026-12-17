<?php

declare(strict_types=1);

namespace App\Chapter01;

use App\Chapter01\Application\MonthlySalesReportGenerator;
use App\Chapter01\Contract\ReportFormatterInterface;
use LogicException;

/**
 * 第1章のコンポジションルート（手動 DI の組み立て場所）。
 *
 * DI コンテナを使わない Pure PHP では、このようにアプリケーションの境界（ファクトリ / エントリーポイント）で
 * 設定値と依存オブジェクトを手動で `new` して組み立てます。
 *
 * TODO:
 * - 設定値（API URL, API Token, 保存先ディレクトリ, 通知チャネル, Webhook URL など）を引数で受け取り、
 *   適切な具象クラスを `new` して `MonthlySalesReportGenerator` を返すメソッドを実装してください。
 * - フォーマッター選択（`'csv'` / `'json'` -> `ReportFormatterInterface`）を解決するメソッドも
 *   ここ（コンポジションルート側）に用意すると、アプリケーションサービス内に `if` 分岐を持ち込まずに済みます。
 */
final class MonthlySalesReportFactory
{
    public function createGenerator(
        string $apiBaseUrl,
        string $apiToken,
        string $outputDirectory,
        string $notifyChannel,
        string $webhookUrl = '',
    ): MonthlySalesReportGenerator {
        // TODO: 各具象クラスを組み立てて MonthlySalesReportGenerator を返す
        throw new LogicException('TODO: implement MonthlySalesReportFactory::createGenerator()');
    }

    public function createFormatter(string $format): ReportFormatterInterface
    {
        // TODO: 'csv' / 'json' に応じたフォーマッターを返し、未知の形式なら InvalidArgumentException を投げる
        throw new LogicException('TODO: implement MonthlySalesReportFactory::createFormatter()');
    }
}
