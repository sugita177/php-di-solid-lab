<?php

declare(strict_types=1);

namespace Tests\Chapter04;

use App\Chapter04\PartA\Contract\ChannelLoggerInterface;
use App\Chapter04\PartA\Infrastructure\AuditChannelLogger;
use App\Chapter04\PartA\Infrastructure\BatchChannelLogger;
use App\Chapter04\PartA\Provider\LoggingServiceProvider;
use App\Chapter04\PartA\Provider\ServiceProviderInterface;
use App\Chapter04\PartA\Service\BatchImportHandler;
use App\Chapter04\PartA\Service\OrderConsoleCommand;
use App\Chapter04\PartA\Service\SecurityAuditHandler;
use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;


/**
 * Part A: Illuminate\Container\Container 実践テスト。
 */
final class ServiceContainerPracticeTest extends TestCase
{
    public function testContextualBindingSwitchesLoggerByConsumer(): void
    {
        $container = new Container();
        $provider = new LoggingServiceProvider();
        $provider->register($container);
        $provider->boot($container);

        $batchHandler = $container->make(BatchImportHandler::class);
        $auditHandler = $container->make(SecurityAuditHandler::class);

        self::assertSame('batch', $batchHandler->run('job-001'));
        self::assertSame('audit', $auditHandler->audit('admin'));
    }

    public function testTwoPhaseProviderBootAllowsResolvingAcrossProviders(): void
    {
        // 1. 2つの ServiceProviderInterface（ProviderA, ProviderB）を匿名クラスで用意する
        //    - ProviderA::boot() の中で ProviderB が register() した依存を $container->make() する
        // 2. 先にすべての register() を回し、その後にすべての boot() を回すブートストラップを実行する
        // 3. 登録順に関係なく ProviderA::boot() が安全に解決できることを検証する
        $container = new Container();

        $providerA = new class () implements ServiceProviderInterface {
            public function register(Container $container): void {}

            public function boot(Container $container): void
            {
                $container->make(ChannelLoggerInterface::class)->log('booted');
            }
        };

        $providerB = new class () implements ServiceProviderInterface {
            public function register(Container $container): void
            {
                $container->singleton(ChannelLoggerInterface::class, BatchChannelLogger::class);
            }
            
            public function boot(Container $container): void {}
        };

        $providers = [$providerA, $providerB]; // A が先、B が後

        foreach ($providers as $provider) {
            $provider->register($container);
        }
        foreach ($providers as $provider) {
            $provider->boot($container);
        }

        $logger = $container->make(ChannelLoggerInterface::class);
        self::assertInstanceOf(BatchChannelLogger::class, $logger);
        self::assertSame(['[batch] booted'], $logger->messages());
    }

    public function testContainerCallInjectsDependenciesIntoHandleMethod(): void
    {
        // 1. Container に ChannelLoggerInterface の実装（例: BatchChannelLogger）を登録する
        // 2. $container->call([OrderConsoleCommand::class, 'handle'], ['targetDate' => '2027-01-02']) を呼ぶ
        // 3. 戻り値が 'batch:2027-01-02' になることを検証する
        $container = new Container();
        $container->bind(ChannelLoggerInterface::class, BatchChannelLogger::class);
        $result = $container->call(OrderConsoleCommand::class . '@handle', ['targetDate' => '2027-01-02']);
        self::assertSame('batch:2027-01-02', $result);
    }

    public function testBindMethodCustomizesSpecificMethodResolution(): void
    {
        // 1. $container->bindMethod([OrderConsoleCommand::class, 'handle'], function (OrderConsoleCommand $command, Container $app): string { ... })
        //    を登録し、handle() 呼び出し時に AuditChannelLogger を渡すようにカスタマイズする
        // 2. $container->call(OrderConsoleCommand::class . '@handle') を実行し、
        //    通常のデフォルトバインディングではなく bindMethod で指定したロガーが使われることを検証する
        $container = new Container();
        $container->bind(ChannelLoggerInterface::class, BatchChannelLogger::class);
        $container->bindMethod(
            [OrderConsoleCommand::class, 'handle'],
            static function (OrderConsoleCommand $command, Container $app) : string {
                return $command->handle($app->make(AuditChannelLogger::class), '2027-01-02');
            }
        );
        $result = $container->call(OrderConsoleCommand::class . '@handle');
        self::assertSame('audit:2027-01-02', $result);
    }
}
