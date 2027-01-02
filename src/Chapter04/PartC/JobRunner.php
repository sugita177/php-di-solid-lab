<?php

declare(strict_types=1);

namespace App\Chapter04\PartC;

/**
 * ワーカープロセス上で繰り返し実行されるジョブハンドラ。
 */
final readonly class JobRunner
{
    public function __construct(
        private RequestContext $context,
    ) {
    }

    /** @return list<string> */
    public function run(string $tenantId, string $event): array
    {
        $this->context->setTenant($tenantId);
        $this->context->recordEvent($event);

        return $this->context->events();
    }
}
