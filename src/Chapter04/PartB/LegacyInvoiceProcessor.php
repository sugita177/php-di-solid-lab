<?php

declare(strict_types=1);

namespace App\Chapter04\PartB;

use DateTimeImmutable;

/**
 * Part B：コンストラクタを変えられないレガシーコードのサンプル。
 *
 * 前提条件：
 * - アプリ中の多くの箇所で `new LegacyInvoiceProcessor()` が直接呼ばれているため、
 *   コンストラクタに必須引数を追加することはできない。
 * - 既存の呼び出し `$processor->process('INV-001', 1000)` の後方互換性を壊さずに、
 *   段階的にテスト可能・DI 可能へリファクタリングする。
 *
 * 1. メソッドインジェクションによる Seam:
 *    - `process()` の末尾にオプショナル引数 `?AuditRecorderInterface $recorder = null` を追加する。
 *    - `$recorder` が渡された（または `Container::call()` で注入された）場合は `$recorder->record(...)` を使い、
 *      `null` の場合のみ従来の `StaticAuditFacade::record(...)` へフォールバックする。
 * 2. Extract and Override による Seam:
 *    - `(new DateTimeImmutable())` の直接生成を `protected function currentDate(): DateTimeImmutable` に切り出す。
 *    - テストでは無名サブクラスで `currentDate()` をオーバーライドして日付を固定できるようにする。
 */
class LegacyInvoiceProcessor
{
    public function process(string $invoiceId, int $amount, ?AuditRecorderInterface $recorder = null): string
    {
        $date = ($this->currentDate())->format('Y-m-d');
        $entry = sprintf('[%s] invoice=%s amount=%d', $date, $invoiceId, $amount);

        if (is_null($recorder)) {
            StaticAuditFacade::record($entry);
        } else {
            $recorder->record($entry);
        }

        return $entry;
    }

    protected function currentDate(): DateTimeImmutable
    {
        return new DateTimeImmutable();
    }
}
