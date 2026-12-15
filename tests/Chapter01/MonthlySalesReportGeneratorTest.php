<?php

declare(strict_types=1);

namespace Tests\Chapter01;

use App\Chapter01\Application\MonthlySalesReportGenerator;
use App\Chapter01\Contract\ClockInterface;
use App\Chapter01\Contract\NotifierInterface;
use App\Chapter01\Contract\OrderProviderInterface;
use App\Chapter01\Contract\ReportFormatterInterface;
use App\Chapter01\Contract\ReportStorageInterface;
use App\Chapter01\Domain\Order;
use App\Chapter01\Domain\OrderStatus;
use App\Chapter01\Domain\SalesReport;
use App\Chapter01\Domain\SalesReportCalculator;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * MonthlySalesReportGenerator の単体テスト。
 *
 * テストダブル（スタブ・スパイ・フェイク）を注入し、I/O ゼロでオーケストレーションを検証します。
 */
final class MonthlySalesReportGeneratorTest extends TestCase
{
    public function testGeneratesReportSavesFormattedContentAndNotifies(): void
    {
        // Arrange: スタブ（入力を返す代役）を用意
        $fixedNow = new DateTimeImmutable('2026-12-14 10:20:30');
        $orderProvider = $this->createOrderProviderStub([
            new Order(OrderStatus::Completed, 10000, true, 'books'),
            new Order(OrderStatus::Cancelled, 5000, false, 'music'),
        ]);
        $clock = $this->createClockStub($fixedNow);
        $formatter = $this->createFormatterStub('csv', 'FORMATTED_CSV_BODY');

        // Arrange: スパイ兼フェイク（呼ばれた引数・回数を記録する代役）を用意
        $storage = new class implements ReportStorageInterface {
            public ?string $savedYearMonth = null;
            public ?DateTimeImmutable $savedAt = null;
            public ?string $savedExtension = null;
            public ?string $savedContents = null;

            public function save(
                string $yearMonth,
                DateTimeImmutable $generatedAt,
                string $extension,
                string $contents,
            ): string {
                $this->savedYearMonth = $yearMonth;
                $this->savedAt = $generatedAt;
                $this->savedExtension = $extension;
                $this->savedContents = $contents;

                return sprintf('/fake/%s_%s.%s', $yearMonth, $generatedAt->format('Ymd_His'), $extension);
            }
        };

        $notifier = new class implements NotifierInterface {
            public int $callCount = 0;
            public ?SalesReport $notifiedReport = null;
            public ?string $notifiedDestination = null;

            public function notifyReportGenerated(SalesReport $report, string $destination): void
            {
                $this->callCount++;
                $this->notifiedReport = $report;
                $this->notifiedDestination = $destination;
            }
        };

        $generator = new MonthlySalesReportGenerator(
            $orderProvider,
            new SalesReportCalculator(),
            $storage,
            $notifier,
            $clock,
        );

        // Act:
        $result = $generator->generate('2026-12', $formatter);

        // Assert:
        self::assertSame('2026-12', $result->report->yearMonth);
        self::assertSame(1, $result->report->orderCount);
        self::assertSame(9_000, $result->report->subtotal);
        self::assertSame(900, $result->report->tax);
        self::assertSame(9_900, $result->report->grandTotal);
        self::assertSame('/fake/2026-12_20261214_102030.csv', $result->destination);
        self::assertSame(1, $notifier->callCount);
        self::assertSame($result->report, $notifier->notifiedReport); 
        self::assertSame('/fake/2026-12_20261214_102030.csv', $notifier->notifiedDestination);
        self::assertSame('2026-12', $storage->savedYearMonth);
        self::assertSame($fixedNow, $storage->savedAt);
        self::assertSame('csv', $storage->savedExtension);
        self::assertSame('FORMATTED_CSV_BODY', $storage->savedContents);
    }

    public function testSwitchesOutputFormatViaMethodInjection(): void
    {
        // TODO: 上記のヘルパー ($this->createOrderProviderStub, $this->createClockStub, $this->createFormatterStub) と
        //       $storage スパイを使って、同じ $generator に対して
        //       1回目: 'csv' の Formatter、2回目: 'json' の Formatter を渡したとき、
        //       保存される拡張子と内容が切り替わることを検証してください。
        // Arrange: スタブ（入力を返す代役）を用意
        $fixedNow = new DateTimeImmutable('2026-12-14 10:20:30');
        $orderProvider = $this->createOrderProviderStub([
            new Order(OrderStatus::Completed, 10000, true, 'books'),
            new Order(OrderStatus::Cancelled, 5000, false, 'music'),
        ]);
        $clock = $this->createClockStub($fixedNow);
        $formatterCsv = $this->createFormatterStub('csv', 'FORMATTED_CSV_BODY');
        $formatterJson = $this->createFormatterStub('json', 'FORMATTED_JSON_BODY');

        // Arrange: スパイ兼フェイク（呼ばれた引数・回数を記録する代役）を用意
        $storage = new class implements ReportStorageInterface {
            public ?string $savedYearMonth = null;
            public ?DateTimeImmutable $savedAt = null;
            public ?string $savedExtension = null;
            public ?string $savedContents = null;

            public function save(
                string $yearMonth,
                DateTimeImmutable $generatedAt,
                string $extension,
                string $contents,
            ): string {
                $this->savedYearMonth = $yearMonth;
                $this->savedAt = $generatedAt;
                $this->savedExtension = $extension;
                $this->savedContents = $contents;

                return sprintf('/fake/%s_%s.%s', $yearMonth, $generatedAt->format('Ymd_His'), $extension);
            }
        };

        $notifier = new class implements NotifierInterface {
            public function notifyReportGenerated(SalesReport $report, string $destination): void {}
        };

        $generator = new MonthlySalesReportGenerator(
            $orderProvider,
            new SalesReportCalculator(),
            $storage,
            $notifier,
            $clock,
        );

        // Act:
        $resultCsv = $generator->generate('2026-12', $formatterCsv);

        // Assert:
        self::assertSame('/fake/2026-12_20261214_102030.csv', $resultCsv->destination);
        self::assertSame('2026-12', $storage->savedYearMonth);
        self::assertSame($fixedNow, $storage->savedAt);
        self::assertSame('csv', $storage->savedExtension);
        self::assertSame('FORMATTED_CSV_BODY', $storage->savedContents);

        // Act:
        $resultJson = $generator->generate('2027-01', $formatterJson);

        // Assert:
        self::assertSame('/fake/2027-01_20261214_102030.json', $resultJson->destination);
        self::assertSame('2027-01', $storage->savedYearMonth);
        self::assertSame($fixedNow, $storage->savedAt);
        self::assertSame('json', $storage->savedExtension);
        self::assertSame('FORMATTED_JSON_BODY', $storage->savedContents);
    }

    public function testDoesNotNotifyWhenStorageFails(): void
    {
        // TODO: save() で `throw new RuntimeException('disk full');` する匿名クラスを作り、
        //       `$this->expectException(RuntimeException::class);` を設定したうえで
        //       try-finally などで $notifier->callCount が 0 であることを検証してください。
        // Arrange: スタブ（入力を返す代役）を用意
        $fixedNow = new DateTimeImmutable('2026-12-14 10:20:30');
        $orderProvider = $this->createOrderProviderStub([
            new Order(OrderStatus::Completed, 10000, true, 'books'),
            new Order(OrderStatus::Cancelled, 5000, false, 'music'),
        ]);
        $clock = $this->createClockStub($fixedNow);
        $formatter = $this->createFormatterStub('csv', 'FORMATTED_CSV_BODY');

        // Arrange: スパイ兼フェイク（呼ばれた引数・回数を記録する代役）を用意
        $storage = new class implements ReportStorageInterface {
            public function save(
                string $yearMonth,
                DateTimeImmutable $generatedAt,
                string $extension,
                string $contents,
            ): string {
                throw new RuntimeException('disk full');
            }
        };

        $notifier = new class implements NotifierInterface {
            public int $callCount = 0;
            public ?SalesReport $notifiedReport = null;
            public ?string $notifiedDestination = null;

            public function notifyReportGenerated(SalesReport $report, string $destination): void
            {
                $this->callCount++;
                $this->notifiedReport = $report;
                $this->notifiedDestination = $destination;
            }
        };

        $generator = new MonthlySalesReportGenerator(
            $orderProvider,
            new SalesReportCalculator(),
            $storage,
            $notifier,
            $clock,
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('disk full');

        // Act:
        try {
            $result = $generator->generate('2026-12', $formatter);
        } finally {
            // Assert
            self::assertSame(0, $notifier->callCount);
        }
    }

    /**
     * @param list<Order> $orders
     */
    private function createOrderProviderStub(array $orders): OrderProviderInterface
    {
        return new class ($orders) implements OrderProviderInterface {
            /** @param list<Order> $orders */
            public function __construct(private readonly array $orders)
            {
            }

            /** @return list<Order> */
            public function getByMonth(string $yearMonth): array
            {
                return $this->orders;
            }
        };
    }

    private function createClockStub(DateTimeImmutable $now): ClockInterface
    {
        return new class ($now) implements ClockInterface {
            public function __construct(private readonly DateTimeImmutable $now)
            {
            }

            public function now(): DateTimeImmutable
            {
                return $this->now;
            }
        };
    }

    private function createFormatterStub(string $extension, string $formattedContent): ReportFormatterInterface
    {
        return new class ($extension, $formattedContent) implements ReportFormatterInterface {
            public function __construct(
                private readonly string $extension,
                private readonly string $formattedContent,
            ) {
            }

            public function format(SalesReport $report): string
            {
                return $this->formattedContent;
            }

            public function extension(): string
            {
                return $this->extension;
            }
        };
    }
}
