<?php

declare(strict_types=1);

namespace App\Chapter04\PartA\Provider;

use App\Chapter04\PartA\Contract\ChannelLoggerInterface;
use App\Chapter04\PartA\Infrastructure\AuditChannelLogger;
use App\Chapter04\PartA\Infrastructure\BatchChannelLogger;
use App\Chapter04\PartA\Service\BatchImportHandler;
use App\Chapter04\PartA\Service\SecurityAuditHandler;
use Illuminate\Container\Container;

/**
 * 第4章 Part A で使用するサービスプロバイダ。
 *
 * - register():
 *   - デフォルトの ChannelLoggerInterface バインディング
 *   - コンテキストバインディング（when()->needs()->give()）で
 *     BatchImportHandler には BatchChannelLogger、
 *     SecurityAuditHandler には AuditChannelLogger を注入する
 * - boot():
 *   - 全プロバイダ登録後に必要な初期化処理（例: 登録済みサービスの解決や設定）を行う
 */
final class LoggingServiceProvider implements ServiceProviderInterface
{
    public function register(Container $container): void
    {
        // デフォルトバインディングと when()->needs()->give() を設定する
        $container->bind(ChannelLoggerInterface::class, BatchChannelLogger::class);

        // when（誰が作られるときに）→ needs（何を要求したら）→ give（何を渡すか）
        $container->when(BatchImportHandler::class)
            ->needs(ChannelLoggerInterface::class)
            ->give(BatchChannelLogger::class);

        $container->when(SecurityAuditHandler::class)
            ->needs(ChannelLoggerInterface::class)
            ->give(AuditChannelLogger::class);
    }
    
    public function boot(Container $container): void
    {
        // boot フェーズでの処理（必要なら初期化ログ出力など）を実装する
    }
}
