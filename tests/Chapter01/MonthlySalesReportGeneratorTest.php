<?php

declare(strict_types=1);

namespace Tests\Chapter01;

use PHPUnit\Framework\TestCase;

/**
 * MonthlySalesReportGenerator の単体テスト。
 *
 * TODO: 手動で作成したテストダブル（スタブ・スパイ・フェイク）を注入し、
 * ネットワークや実ファイルシステムを使わずに以下を検証してみましょう。
 * - OrderProviderInterface のスタブが返した注文が正しく集計・保存されること
 * - ClockInterface に固定時刻を注入し、期待通りのタイムスタンプ付き識別子で保存されること
 * - メソッドインジェクションで渡した ReportFormatterInterface に応じて出力内容が切り替わること
 * - NotifierInterface のスパイを使い、期待した内容で1回だけ通知が呼ばれたことを検証すること
 * - （余裕があれば）コンポジションルート相当のファクトリで本番用実装を組み立てられることも確認する
 */
final class MonthlySalesReportGeneratorTest extends TestCase
{
    public function testPlaceholder(): void
    {
        $this->markTestIncomplete('TODO: Implement MonthlySalesReportGenerator unit tests with test doubles.');
    }
}
