<?php

declare(strict_types=1);

namespace Tests\Chapter04;

use App\Chapter04\PartB\AuditRecorderInterface;
use App\Chapter04\PartB\LegacyInvoiceProcessor;
use App\Chapter04\PartB\StaticAuditFacade;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Illuminate\Container\Container;
use Override;

/**
 * Part B: レガシーコードへの段階的 DI 導入（Seam & メソッドインジェクション）テスト。
 */
final class LegacySeamRefactoringTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        StaticAuditFacade::reset();
    }

    public function testKeepsBackwardCompatibilityForExistingCallers(): void
    {
        // 既存の呼び出し方（引数なし new + process 2引数）が壊れていないことを保証する回帰テスト
        $processor = new LegacyInvoiceProcessor();

        $result = $processor->process('INV-001', 1000);

        self::assertStringContainsString('invoice=INV-001 amount=1000', $result);
        self::assertCount(1, StaticAuditFacade::logs());
    }

    public function testSupportsOptionalMethodInjectionAndContainerCall(): void
    {
        // 1. AuditRecorderInterface のスパイ（記録用匿名クラス）を作り、
        //    $processor->process('INV-002', 2000, $spy) を呼ぶと、
        //    StaticAuditFacade::logs() が空（0件）のまま、$spy に記録されることを検証する。
        // 2. さらに Illuminate\Container\Container に AuditRecorderInterface を登録し、
        //    $container->call([$processor, 'process'], ['invoiceId' => 'INV-003', 'amount' => 3000])
        //    を呼ぶと、コンテナが AuditRecorderInterface を自動解決して注入することを検証する。
        $recorderSpy = new class () implements AuditRecorderInterface {
            public int $count = 0;

            public function record(string $entry): void
            {
                $this->count++;
            }
        };

        $processor = new LegacyInvoiceProcessor();
        $resultA = $processor->process('INV-002', 2000, $recorderSpy);
        self::assertStringContainsString('invoice=INV-002 amount=2000', $resultA);
        self::assertCount(0, StaticAuditFacade::logs());
        self::assertSame(1, $recorderSpy->count);

        $container = new Container();
        $container->instance(AuditRecorderInterface::class, $recorderSpy);
        $resultB = $container->call([$processor, 'process'], ['invoiceId' => 'INV-003', 'amount' => 3000]);
        self::assertIsString($resultB);
        self::assertStringContainsString('invoice=INV-003 amount=3000', $resultB);
        self::assertCount(0, StaticAuditFacade::logs());
        self::assertSame(2, $recorderSpy->count);
    }

    public function testExtractAndOverrideSeamFixesCurrentDate(): void
    {
        // `new class extends LegacyInvoiceProcessor` で `protected function currentDate(): DateTimeImmutable`
        // だけをオーバーライド（例: 2027-01-02）し、
        // 戻り値が '[2027-01-02] invoice=INV-004 amount=4000' と完全に決定的になることを検証する。
        $processor = new class extends LegacyInvoiceProcessor {
            #[Override]
            protected function currentDate(): DateTimeImmutable
            {
                return new DateTimeImmutable('2027-01-02');
            }
        };
        $result = $processor->process('INV-004', 4000);
        self::assertSame('[2027-01-02] invoice=INV-004 amount=4000', $result);
    }
}
