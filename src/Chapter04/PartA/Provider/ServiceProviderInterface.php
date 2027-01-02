<?php

declare(strict_types=1);

namespace App\Chapter04\PartA\Provider;

use Illuminate\Container\Container;

/**
 * サービスプロバイダの基本契約（register と boot の2段階起動）。
 */
interface ServiceProviderInterface
{
    /**
     * コンテナへのバインディング登録のみを行う（他のサービスを make() しない）。
     */
    public function register(Container $container): void;

    /**
     * すべてのプロバイダの register() 完了後に呼ばれる初期化フェーズ。
     */
    public function boot(Container $container): void;
}
