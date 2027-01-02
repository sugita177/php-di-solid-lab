<?php

declare(strict_types=1);

namespace App\Chapter04\PartB;

/**
 * 静的ファサード（StaticAuditFacade）を置き換えるための新しい抽象契約。
 */
interface AuditRecorderInterface
{
    public function record(string $entry): void;
}
