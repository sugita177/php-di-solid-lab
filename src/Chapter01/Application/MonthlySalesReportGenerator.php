<?php

declare(strict_types=1);

namespace App\Chapter01\Application;

/**
 * 月次売上レポート生成のユースケースを調整するサービスクラス（オーケストレータ）。
 *
 * TODO: あなたの設計方針に沿って以下を実装してください。
 * 1. コンストラクタインジェクション:
 *    - `OrderProviderInterface`, `SalesReportCalculator`, `ReportStorageInterface`,
 *      `NotifierInterface`, `ClockInterface` などの必須依存を `private readonly` で受け取る。
 * 2. メソッドインジェクション:
 *    - 実行ごとに切り替える `ReportFormatterInterface` をメソッド引数で受け取る設計にしてみましょう。
 * 3. メソッドの責務:
 *    - 自身では計算・HTTP通信・ファイル書き込み・時刻生成を行わず、
 *      各コラボレータを順番に呼び出して結果を組み立てることだけに集中させます。
 */
final readonly class MonthlySalesReportGenerator
{
    // TODO: コンストラクタと実行メソッドを定義・実装する
}
