<?php

declare(strict_types=1);

namespace App\Chapter01\Contract;

use App\Chapter01\Domain\SalesReport;

/**
 * 集計結果を特定のフォーマット（CSV / JSON など）へ整形するインターフェース（OCP / ISP）。
 *
 * TODO: 以下を考えてメソッドを定義してください。
 * - `SalesReport` を受け取って整形後の文字列を返すメソッド（例: `format(SalesReport $report): string`）。
 * - ファイル拡張子（`csv`, `json` など）を誰が知るべきか？（例: `extension(): string` をこのインターフェースに持たせるか？）
 * - 新しいフォーマット（例: Markdown, TSV）を追加するとき、既存クラスを修正せず
 *   このインターフェースの実装クラスを追加するだけで済むか確認しましょう。
 */
interface ReportFormatterInterface
{
    // TODO: format メソッド（および必要なら拡張子取得メソッド）を定義する
}
