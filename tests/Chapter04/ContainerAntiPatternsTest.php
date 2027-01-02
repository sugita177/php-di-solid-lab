<?php

declare(strict_types=1);

namespace Tests\Chapter04;

use App\Chapter04\PartC\ConfigurablePriceCalculator;
use App\Chapter04\PartC\DiscountingPriceCalculator;
use App\Chapter04\PartC\JobRunner;
use App\Chapter04\PartC\PriceCalculatorInterface;
use App\Chapter04\PartC\RequestContext;
use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;

/**
 * Part C: DI コンテナのアンチパターン再現と対策テスト。
 */
final class ContainerAntiPatternsTest extends TestCase
{
    public function testSingletonPollutesStateAcrossWorkerJobs(): void
    {
        // 【アンチパターン再現】
        // 長時間プロセス（ワーカー）で可変状態を持つクラスを singleton にすると、
        // エラーにならず「前のテナントのデータが次のジョブに漏れる」サイレントバグが起きる。
        $container = new Container();
        $container->singleton(RequestContext::class);

        $firstEvents = $container->make(JobRunner::class)->run('tenant-a', 'order-created');
        self::assertSame(['tenant-a:order-created'], $firstEvents);

        // 2回目のジョブ（tenant-b）なのに、tenant-a のイベントが残留（汚染）している！
        $secondEvents = $container->make(JobRunner::class)->run('tenant-b', 'invoice-paid');
        self::assertSame([
            'tenant-a:order-created',
            'tenant-b:invoice-paid',
        ], $secondEvents);
    }

    public function testScopedAndForgetScopedInstancesIsolateWorkerJobs(): void
    {
        // (対策検証):
        // 1. $container->scoped(RequestContext::class) で登録する。
        // 2. 1回目のジョブ内では同じ scoped インスタンスが共有されることを確認し、
        //    ジョブ終了時に $container->forgetScopedInstances() を呼ぶ。
        // 3. 2回目のジョブ（tenant-b）では ['tenant-b:invoice-paid'] のみとなり、
        //    tenant-a の状態が一切漏れないことを検証する。
        $container = new Container();

        $container->scoped(RequestContext::class);
        $container->singleton(RequestContext::class);
        $firstEvents = $container->make(JobRunner::class)->run('tenant-a', 'order-created');
        self::assertSame(['tenant-a:order-created'], $firstEvents);
        $container->forgetScopedInstances();
        
        $container->scoped(RequestContext::class);
        $secondEvents = $container->make(JobRunner::class)->run('tenant-b', 'invoice-paid');
        self::assertSame(['tenant-b:invoice-paid'], $secondEvents);
        $container->forgetScopedInstances();
    }

    public function testResolvingHookMutatingBusinessLogicIsImplicit(): void
    {
        // 【アンチパターン再現】
        // resolving フックで業務計算（割引率）を暗黙に書き換えると、
        // 呼び出し元のコードからは「なぜ 800 円になったのか」が追えなくなる。
        $container = new Container();
        $container->bind(PriceCalculatorInterface::class, ConfigurablePriceCalculator::class);
        $container->resolving(ConfigurablePriceCalculator::class, static function (ConfigurablePriceCalculator $calc): void {
            $calc->setDiscountRate(0.20);
        });

        $calculator = $container->make(PriceCalculatorInterface::class);

        self::assertSame(800, $calculator->calculate(1000));
    }

    public function testExplicitDecoratorMakesBehaviorTransparentAndTestable(): void
    {
        // (対策検証):
        // 1. resolving フックは使わず、ConfigurablePriceCalculator（割引率 0.0）を
        //    DiscountingPriceCalculator(..., 0.20) で明示的にラップする。
        // 2. コンテナなしでも単体テストでき、コンテナ経由でバインドする場合も
        //    バインディング定義を見れば 20% 割引が適用されていることが一目で分かる状態を検証する。
        $container = new Container();
        $container->bind(PriceCalculatorInterface::class, ConfigurablePriceCalculator::class);
        

        $calculator = new DiscountingPriceCalculator(
            new ConfigurablePriceCalculator(),
            0.20
        );
        self::assertSame(800, $calculator->calculate(1000));
    }
}
