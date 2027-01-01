<?php

declare(strict_types=1);

namespace Tests\Chapter03\Fixtures;

interface TenantAwareInterface
{
    public function setTenantId(string $tenantId): void;

    public function tenantId(): ?string;
}
