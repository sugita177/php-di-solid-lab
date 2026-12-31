<?php

declare(strict_types=1);

namespace Tests\Chapter02;

use App\Chapter01\Application\GeneratedReport;
use App\Chapter01\Application\MonthlySalesReportGenerator;
use App\Chapter01\Contract\ClockInterface;
use App\Chapter01\Contract\NotifierInterface;
use App\Chapter01\Contract\OrderProviderInterface;
use App\Chapter01\Contract\ReportFormatterInterface;
use App\Chapter01\Contract\ReportStorageInterface;
use App\Chapter01\Domain\OrderStatus;
use App\Chapter01\Domain\Order;
use App\Chapter01\Domain\ReportDestination;
use App\Chapter01\Domain\SalesReport;
use App\Chapter01\Domain\SalesReportCalculator;
use App\Chapter01\Infrastructure\CsvReportFormatter;
use App\Chapter02\Exception\CircularDependencyException;
use App\Chapter02\Exception\ContainerException;
use App\Chapter02\Exception\NotInstantiableException;
use App\Chapter02\Exception\UnresolvableParameterException;
use App\Chapter02\MiniContainer;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tests\Chapter02\Fixtures\CircularA;
use Tests\Chapter02\Fixtures\GreetingInterface;
use Tests\Chapter02\Fixtures\HelloGreeting;
use Tests\Chapter02\Fixtures\InvokableController;
use Tests\Chapter02\Fixtures\LeafDependency;
use Tests\Chapter02\Fixtures\MidDependency;
use Tests\Chapter02\Fixtures\ServiceWithOptionalAndPrimitive;
use Tests\Chapter02\Fixtures\TopService;
use Tests\Chapter02\Fixtures\UnboundInterface;
use UnderflowException;

/**
 * MiniContainer の単体テスト。
 *
 * Step 1 -> Step 2 -> Step 3 -> Step 4 の順に、TODO 部分のテストを自分で埋めながら実装を進めてください。
 * Fixtures クラスは `tests/Chapter02/Fixtures/` に用意してあります。
 */
final class MiniContainerTest extends TestCase
{
    // =========================================================================
    // Step 1: 基本バインディングとオートワイヤリング
    // =========================================================================

    public function testResolvesConcreteClassWithoutExplicitBinding(): void
    {
        $container = new MiniContainer();

        $leaf = $container->make(LeafDependency::class);

        self::assertInstanceOf(LeafDependency::class, $leaf);
        self::assertSame('leaf', $leaf->tag());
    }

    public function testAutowiresNestedConstructorDependencies(): void
    {
        // TopService::class を make() し、MidDependency -> LeafDependency まで自動解決されることを検証する
        $container = new MiniContainer();

        $topService = $container->make(TopService::class);

        self::assertInstanceOf(TopService::class, $topService);
        self::assertInstanceOf(MidDependency::class, $topService->mid);
        self::assertInstanceOf(LeafDependency::class, $topService->mid->leaf);
    }

    public function testBindReturnsNewInstanceEachTime(): void
    {
        $container = new MiniContainer();
        $container->bind(LeafDependency::class);

        $first = $container->make(LeafDependency::class);
        $second = $container->make(LeafDependency::class);

        self::assertTrue($container->has(LeafDependency::class));
        self::assertNotSame($first, $second);
    }

    public function testSingletonReturnsSameInstanceEachTime(): void
    {
        // singleton(LeafDependency::class) を登録し、2回 make() した結果が assertSame で同一インスタンスになることを検証する
        $container = new MiniContainer();
        $container->singleton(LeafDependency::class);

        $first = $container->make(LeafDependency::class);
        $second = $container->make(LeafDependency::class);

        self::assertTrue($container->has(LeafDependency::class));
        self::assertSame($first, $second);
    }

    public function testInstanceRegistersExistingObject(): void
    {
        // 先に new LeafDependency() を作り instance() で登録したあと、make() が同じインスタンスを返すことを検証する
        $leaf = new LeafDependency();
        $container = new MiniContainer();
        $container->instance(LeafDependency::class, $leaf);
        self::assertTrue($container->has(LeafDependency::class));
        self::assertSame($leaf, $container->make(LeafDependency::class));
    }

    public function testBindsInterfaceToConcreteAndResolvesDependentClass(): void
    {
        // GreetingInterface::class に HelloGreeting::class を bind し、
        // InvokableController::class を make() して動作することを検証する
        $container = new MiniContainer();
        $container->bind(GreetingInterface::class, HelloGreeting::class);
        $controller = $container->make(InvokableController::class);
        $leaf = new LeafDependency();
        self::assertInstanceOf(InvokableController::class, $controller);
        self::assertSame("Hello, PHP 8.5 [leaf]!", $controller->handle($leaf, 'PHP 8.5'));
    }

    // =========================================================================
    // Step 2: パラメータ解決の優先順位・専用例外・循環参照検知
    // =========================================================================

    public function testResolvesParametersWithPriorityExplicitThenContainerThenDefault(): void
    {
        // ServiceWithOptionalAndPrimitive::class を使い、
        // 1) GreetingInterface を bind した状態で ['label' => 'custom'] のみ渡すと、
        //    greeting はコンテナ解決（HelloGreeting）、limit はデフォルト値（10）になること
        // 2) ['label' => 'override', 'greeting' => null, 'limit' => 99] を渡すと、
        //    明示的パラメータがコンテナ解決より優先されること
        // をそれぞれ検証する
        $container = new MiniContainer();
        $container->bind(GreetingInterface::class, HelloGreeting::class);
        $service = $container->make(ServiceWithOptionalAndPrimitive::class, ['label' => 'custom']);
        $serviceOverridden = $container->make(
            ServiceWithOptionalAndPrimitive::class,
            ['label' => 'override', 'greeting' => null, 'limit' => 99]
        );

        self::assertSame('custom', $service->label);
        self::assertInstanceOf(HelloGreeting::class, $service->greeting);
        self::assertSame(10, $service->limit);

        self::assertSame('override', $serviceOverridden->label);
        self::assertSame(null, $serviceOverridden->greeting);
        self::assertSame(99, $serviceOverridden->limit);
    }

    public function testThrowsWhenInitializedSingletonIsResolvedWithParameters(): void
    {
        // ServiceWithOptionalAndPrimitive::class を singleton 登録し、
        // 1回目を ['label' => 'first'] で解決したあと、
        // 2回目を ['label' => 'second'] で解決しようとすると ContainerException が投げられることを検証する
        $container = new MiniContainer();
        $container->singleton(ServiceWithOptionalAndPrimitive::class);
        $container->make(ServiceWithOptionalAndPrimitive::class, ['label' => 'first']);
        $this->expectException(ContainerException::class);
        $container->make(ServiceWithOptionalAndPrimitive::class, ['label' => 'second']);
    }

    public function testThrowsNotInstantiableExceptionForUnboundInterface(): void
    {
        // UnboundInterface::class を make() すると NotInstantiableException が投げられることを検証する
        $container = new MiniContainer();
        $this->expectException(NotInstantiableException::class);
        $container->make(UnboundInterface::class);
    }

    public function testThrowsUnresolvableParameterExceptionForMissingPrimitive(): void
    {
        // 必須の string $label を渡さずに ServiceWithOptionalAndPrimitive::class を make() すると
        // UnresolvableParameterException が投げられることを検証する
        $container = new MiniContainer();
        $container->bind(GreetingInterface::class, HelloGreeting::class);
        $this->expectException(UnresolvableParameterException::class);
        $container->make(ServiceWithOptionalAndPrimitive::class, ['limit' => 1]);
    }

    public function testDetectsCircularDependency(): void
    {
        // CircularA::class（CircularA -> CircularB -> CircularA）を make() すると
        // CircularDependencyException が投げられることを検証する
        $container = new MiniContainer();
        $this->expectException(CircularDependencyException::class);
        $container->make(CircularA::class);
    }

    // =========================================================================
    // Step 3: メソッドインジェクション (call)
    // =========================================================================

    public function testCallsClosureWithInjectedDependenciesAndRuntimeParameters(): void
    {
        // GreetingInterface を bind したうえで、
        // function (GreetingInterface $greeting, string $target, string $mark = '!'): string
        // のクロージャを $container->call(..., ['target' => 'PHP 8.5']) で実行し結果を検証する
        $container = new MiniContainer();
        $container->bind(GreetingInterface::class, HelloGreeting::class);
        $result = $container->call(
            static function (GreetingInterface $greeting, string $target, string $mark = '!') : string {
                return $greeting->greet($target) . $mark;
            },
            ['target' => 'PHP 8.5']
        );

        self::assertSame('Hello, PHP 8.5!', $result);
    }

    public function testCallsObjectMethodWithMethodInjection(): void
    {
        // new InvokableController(new HelloGreeting()) を用意し、
        // $container->call([$controller, 'handle'], ['name' => 'DI', 'suffix' => '?'])
        // で LeafDependency が自動注入され期待文字列が返ることを検証する
        $container = new MiniContainer();
        $container->bind(LeafDependency::class);
        $container->bind(GreetingInterface::class, HelloGreeting::class);
        $controller = new InvokableController(new HelloGreeting());
        $result = $container->call([$controller, 'handle'], ['name' => 'DI', 'suffix' => '?']);
        self::assertSame('Hello, DI [leaf]?', $result);
    }

    public function testCallsClassMethodByResolvingTargetObjectFromContainer(): void
    {
        // GreetingInterface を bind したうえで、
        // $container->call([InvokableController::class, 'handle'], ['name' => 'Container'])
        // でターゲット自身もコンテナから解決して実行できることを検証する
        $container = new MiniContainer();
        $container->bind(LeafDependency::class);
        $container->bind(GreetingInterface::class, HelloGreeting::class);
        $result = $container->call([InvokableController::class, 'handle'], ['name' => 'Container']);
        self::assertSame('Hello, Container [leaf]!', $result);
    }

    // =========================================================================
    // Step 4: 第1章クラスとの統合検証（手動 DI との比較）
    // =========================================================================

    public function testAutowiresChapter01MonthlySalesReportGenerator(): void
    {
        // 第1章の 4 つのインターフェース（OrderProviderInterface, ReportStorageInterface,
        // NotifierInterface, ClockInterface）にテスト用の匿名実装を instance() 登録し、
        // MonthlySalesReportGenerator::class を make() で自動組み立てして
        // call([$generator, 'generate'], ['yearMonth' => '2026-12', 'formatter' => new CsvReportFormatter()])
        // が成功することを検証する

        // Arrange: スタブ（入力を返す代役）を用意
        $orderProvider = new class implements OrderProviderInterface {
            /** @return list<Order> */
            public function getByMonth(string $yearMonth): array
            {
                return [new Order(OrderStatus::Completed, 10_000, true, 'books')];
            }
        };
        $fixedNow = new DateTimeImmutable('2026-12-14 10:20:30');
        $clock = new class ($fixedNow) implements ClockInterface {
            public function __construct(private readonly DateTimeImmutable $now)
            {
            }

            public function now(): DateTimeImmutable
            {
                return $this->now;
            }
        };

        $notifier = new class implements NotifierInterface {
            public int $callCount = 0;
            public ?SalesReport $notifiedReport = null;
            public ?ReportDestination $notifiedDestination = null;

            public function notifyReportGenerated(SalesReport $report, ReportDestination $destination): void
            {
                $this->callCount++;
                $this->notifiedReport = $report;
                $this->notifiedDestination = $destination;
            }
        };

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
            ): ReportDestination {
                $this->savedYearMonth = $yearMonth;
                $this->savedAt = $generatedAt;
                $this->savedExtension = $extension;
                $this->savedContents = $contents;

                return new ReportDestination(sprintf('/fake/%s_%s.%s', $yearMonth, $generatedAt->format('Ymd_His'), $extension));
            }
        };

        $container = new MiniContainer();
        $container->instance(OrderProviderInterface::class, $orderProvider);
        $container->instance(ClockInterface::class, $clock);
        $container->instance(NotifierInterface::class, $notifier);
        $container->instance(ReportStorageInterface::class, $storage);
        $container->bind(SalesReportCalculator::class);
        $generator = $container->make(MonthlySalesReportGenerator::class);
        
        // Act:
        $result = $container->call(
            [$generator, 'generate'],
            ['yearMonth' => '2026-12', 'formatter' => new CsvReportFormatter()]
        );

        // Assert:
        self::assertInstanceOf(GeneratedReport::class, $result);
        self::assertSame('2026-12', $result->report->yearMonth);
        self::assertSame(1, $result->report->orderCount);
        self::assertSame(9_000, $result->report->subtotal);
        self::assertSame(900, $result->report->tax);
        self::assertSame(9_900, $result->report->grandTotal);
        self::assertEquals(new ReportDestination('/fake/2026-12_20261214_102030.csv'), $result->destination);
        self::assertSame(1, $notifier->callCount);
        self::assertSame($result->report, $notifier->notifiedReport); 
        self::assertEquals(new ReportDestination('/fake/2026-12_20261214_102030.csv'), $notifier->notifiedDestination);
        self::assertSame('2026-12', $storage->savedYearMonth);
        self::assertSame($fixedNow, $storage->savedAt);
        self::assertSame('csv', $storage->savedExtension);
        self::assertNotEmpty($storage->savedContents);
    }
}
