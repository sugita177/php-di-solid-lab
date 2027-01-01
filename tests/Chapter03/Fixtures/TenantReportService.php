<?php

declare(strict_types=1);

namespace Tests\Chapter03\Fixtures;

final class TenantReportService implements TenantAwareInterface
{
    private ?string $tenantId = null;

    public function setTenantId(string $tenantId): void
    {
        $this->tenantId = $tenantId;
    }

    public function tenantId(): ?string
    {
        return $this->tenantId;
    }
}
