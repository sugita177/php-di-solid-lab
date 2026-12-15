<?php

declare(strict_types=1);

namespace App\Chapter01\Contract;

use App\Chapter01\Domain\ReportDestination;
use DateTimeImmutable;

/**
 * 整形済みレポートの保存先を抽象化するインターフェース（DIP）。
 */
interface ReportStorageInterface
{
    // レポートを保存するメソッドシグネチャを定義する
    public function save(string $yearMonth, DateTimeImmutable $generatedAt, string $extension, string $contents): ReportDestination;
}
