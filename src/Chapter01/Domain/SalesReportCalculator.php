<?php

declare(strict_types=1);

namespace App\Chapter01\Domain;

/**
 * 売上レポートの業務ロジック（純粋な計算・集計）を担当するクラス。
 *
 * TODO: 以下を実装してください。
 * - レガシーコードから「業務ロジック」部分だけをここへ移植します。
 *   1. `completed` 以外の注文を除外する
 *   2. VIP かつ閾値（10,000円）以上の注文に 10% 割引を適用する
 *   3. 消費税（10%、小数点以下切り捨て）と合計金額を計算する
 *   4. カテゴリ別集計を行う
 * - 外部I/O（ファイル・HTTP・現在時刻）への依存は一切持たせないでください。
 * - 税率や割引率を定数のままにするか、コンストラクタで設定可能にするかも検討してみてください。
 */
final class SalesReportCalculator
{
    // TODO: calculate メソッド（入力: yearMonth と list<Order>、出力: SalesReport）を定義・実装する
}
