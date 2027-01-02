<?php

declare(strict_types=1);

namespace App\Chapter04\PartB;

/**
 * テストを困難にする静的ファサード／グローバル状態風のレガシー依存。
 */
final class StaticAuditFacade
{
    /** @var list<string> */
    private static array $logs = [];

    public static function record(string $entry): void
    {
        self::$logs[] = $entry;
    }

    /** @return list<string> */
    public static function logs(): array
    {
        return self::$logs;
    }

    public static function reset(): void
    {
        self::$logs = [];
    }
}
