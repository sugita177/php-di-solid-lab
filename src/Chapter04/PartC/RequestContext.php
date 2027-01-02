<?php

declare(strict_types=1);

namespace App\Chapter04\PartC;

/**
 * リクエスト／ジョブ単位の可変状態を保持するコンテキストクラス。
 *
 * 注意: このような可変状態を持つクラスを長時間プロセスのコンテナで `singleton` にすると
 *       別ジョブ・別テナントへの状態汚染（情報漏洩）を引き起こします。
 */
final class RequestContext
{
    private ?string $tenantId = null;

    /** @var list<string> */
    private array $events = [];

    public function setTenant(string $tenantId): void
    {
        $this->tenantId = $tenantId;
    }

    public function recordEvent(string $event): void
    {
        $this->events[] = sprintf('%s:%s', $this->tenantId ?? 'none', $event);
    }

    /** @return list<string> */
    public function events(): array
    {
        return $this->events;
    }
}
