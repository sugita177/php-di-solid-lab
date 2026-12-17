<?php

declare(strict_types=1);

namespace Tests\Chapter01;

use PHPUnit\Framework\TestCase;

/**
 * LocalFileReportStorage の結合テスト（一時ディレクトリ使用）。
 *
 * TODO:
 * - `sys_get_temp_dir() . '/php-di-solid-lab-test-' . uniqid()` のような一時ディレクトリを作成し、
 *   `LocalFileReportStorage::save()` がファイルを正しく書き出し、`ReportDestination` を返すことを検証する。
 * - `tearDown()` でテスト中に作成したファイル・ディレクトリを後片付けする。
 */
final class LocalFileReportStorageTest extends TestCase
{
    public function testPlaceholder(): void
    {
        $this->markTestIncomplete('TODO: Implement LocalFileReportStorage test.');
    }
}
