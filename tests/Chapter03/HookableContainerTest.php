<?php

declare(strict_types=1);

namespace Tests\Chapter03;

use App\Chapter03\HookableContainer;
use PHPUnit\Framework\TestCase;
use Tests\Chapter03\Fixtures\ConfigInterface;
use Tests\Chapter03\Fixtures\ConfigurableClient;
use Tests\Chapter03\Fixtures\StaticConfig;
use Tests\Chapter03\Fixtures\TenantAwareInterface;
use Tests\Chapter03\Fixtures\TenantReportService;

/**
 * HookableContainer の単体テスト。
 *
 * 1本目のテストを参考に、残りの TODO テストケースを埋めながらフック機構を実装してください。
 */
final class HookableContainerTest extends TestCase
{
    public function testFiresLifecycleHooksInExpectedOrderWithTypeSpecificBeforeGlobal(): void
    {
        $container = new HookableContainer();
        /** @var list<string> $events */
        $events = [];

        $container->beforeResolving(function (string $abstract) use (&$events): void {
            $events[] = 'before:global:' . $abstract;
        });
        $container->beforeResolving(TenantReportService::class, function (string $abstract) use (&$events): void {
            $events[] = 'before:type:' . $abstract;
        });

        $container->resolving(function (object $instance) use (&$events): void {
            $events[] = 'resolving:global:' . $instance::class;
        });
        $container->resolving(TenantReportService::class, function (object $instance) use (&$events): void {
            $events[] = 'resolving:type:' . $instance::class;
        });

        $container->afterResolving(function (object $instance) use (&$events): void {
            $events[] = 'after:global:' . $instance::class;
        });
        $container->afterResolving(TenantReportService::class, function (object $instance) use (&$events): void {
            $events[] = 'after:type:' . $instance::class;
        });

        $container->make(TenantReportService::class);

        self::assertSame([
            'before:type:' . TenantReportService::class,
            'before:global:' . TenantReportService::class,
            'resolving:type:' . TenantReportService::class,
            'resolving:global:' . TenantReportService::class,
            'after:type:' . TenantReportService::class,
            'after:global:' . TenantReportService::class,
        ], $events);
    }

    public function testFiresInterfaceHookWhenResolvingConcreteImplementation(): void
    {
        // 1. TenantAwareInterface::class に対して resolving フックを登録し、
        //    $instance instanceof TenantAwareInterface なら $instance->setTenantId('tenant-a') を実行する。
        // 2. TenantReportService::class を make() し、コンストラクタに一切手を加えず
        //    $service->tenantId() === 'tenant-a' になることを検証する。
        $container = new HookableContainer();

        $container->resolving(TenantAwareInterface::class, function (object $instance): void {
            if ($instance instanceof TenantAwareInterface) {
                $instance->setTenantId('tenant-a');
            }
        });
        $service = $container->make(TenantReportService::class);
        self::assertSame('tenant-a', $service->tenantId());
    }

    public function testSkipsHooksOnSubsequentSingletonResolution(): void
    {
        // 1. TenantReportService::class を singleton 登録し、
        //    beforeResolving / resolving / afterResolving の呼び出し回数をカウントする。
        // 2. make() を 2 回呼び出し、同じインスタンスが返ることと、
        //    各フックのカウントが 1 回ずつ（2回目はスキップ）であることを検証する。
        $container = new HookableContainer();
        $counts = [
            'beforeResolving' => 0,
            'resolving' => 0,
            'afterResolving' => 0,
        ];

        $container->beforeResolving(TenantAwareInterface::class, function () use (&$counts): void {
            $counts['beforeResolving']++;
        });
        $container->resolving(TenantAwareInterface::class, function () use (&$counts): void {
            $counts['resolving']++;
        });
        $container->afterResolving(TenantAwareInterface::class, function () use (&$counts): void {
            $counts['afterResolving']++;
        });

        $container->singleton(TenantAwareInterface::class, TenantReportService::class);
        $instanceA = $container->make(TenantAwareInterface::class);
        self::assertSame(
            [
                'beforeResolving' => 1,
                'resolving' => 1,
                'afterResolving' => 1,
            ],
            $counts
        );
        $instanceB = $container->make(TenantAwareInterface::class);
        self::assertSame($instanceA, $instanceB);
        self::assertSame(
            [
                'beforeResolving' => 1,
                'resolving' => 1,
                'afterResolving' => 1,
            ],
            $counts
        );
    }

    public function testRebindingFiresOnlyAfterAbstractWasResolvedAndUpdatesConsumer(): void
    {
        // 1. ConfigInterface::class に StaticConfig('prod') を bind する
        // 2. rebinding(ConfigInterface::class, ...) を登録し、コールバック呼び出し回数を記録する
        // 3. まだ make() していない状態で ConfigInterface::class を StaticConfig('staging') に再バインドし、
        //    この時点では rebinding が発火しない（回数 === 0）ことを検証する
        // 4. ConfigurableClient::class を make() し、rebinding コールバック内で $client->setConfig($newConfig) を呼ぶようにしたうえで、
        //    ConfigInterface::class を StaticConfig('test') に再バインド（または instance 登録）すると、
        //    rebinding が発火し $client->currentEnv() === 'test' に追従することを検証する
        $container = new HookableContainer();

        $container->bind(ConfigInterface::class, static fn () => new StaticConfig('prod'));
        $count = 0;
        $container->rebinding(ConfigInterface::class, function () use (&$count): void {
            $count++;
        });

        $container->bind(ConfigInterface::class, static fn () => new StaticConfig('staging'));
        self::assertSame(0, $count);

        $client = $container->make(ConfigurableClient::class);
        self::assertSame('staging', $client->currentEnv());

        $container->rebinding(ConfigInterface::class, function (object $newConfig) use ($client): void {
            if ($newConfig instanceof ConfigInterface) {
                $client->setConfig($newConfig);
            }
        });
        $container->bind(ConfigInterface::class, static fn (): ConfigInterface => new StaticConfig('test'));
        self::assertSame(1, $count);
        self::assertSame('test', $client->currentEnv());
    }
}
