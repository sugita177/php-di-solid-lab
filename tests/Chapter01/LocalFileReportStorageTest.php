<?php

declare(strict_types=1);

namespace Tests\Chapter01;

use App\Chapter01\Infrastructure\LocalFileReportStorage;
use DateTimeImmutable;
use FilesystemIterator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * LocalFileReportStorage の結合テスト（一時ディレクトリ使用）。
 */
final class LocalFileReportStorageTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempDir = sys_get_temp_dir() . '/php-di-solid-lab-test-' . bin2hex(random_bytes(8));
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDir);
        parent::tearDown();
    }

    public function testCreatesDirectoryAndSavesFileWithExpectedPath(): void
    {
        // 1. Arrange:
        //    - 未作成のディレクトリ（例: $this->tempDir . '/nested/reports'）を指定して LocalFileReportStorage を生成
        //    - 固定日時（例: new DateTimeImmutable('2026-12-17 21:00:00')）を用意
        // 2. Act:
        //    - $storage->save('2026-12', $generatedAt, 'csv', "header\nrow\n") を呼ぶ
        // 3. Assert:
        //    - $destination->value が $this->tempDir . '/nested/reports/report_2026-12_20261217_210000.csv' であること
        //    - file_exists($destination->value) が true であること
        //    - file_get_contents($destination->value) が書き込んだ文字列と一致すること
        $dir = $this->tempDir . '/nested/reports';
        $generatedAt = new DateTimeImmutable('2026-12-17 21:00:00');
        $storage = new LocalFileReportStorage($dir);

        $destination = $storage->save('2026-12', $generatedAt, 'csv', "header\nrow\n");

        self::assertSame(
            $this->tempDir . '/nested/reports/report_2026-12_20261217_210000.csv',
            $destination->value
        );

        self::assertFileExists($destination->value);

        self::assertSame(
            "header\nrow\n",
            file_get_contents($destination->value)
        );
    }

    public function testNormalizesTrailingSlashInBaseDirectory(): void
    {
        // $this->tempDir . '/' のように末尾スラッシュ付きで生成しても、
        // 返されるパスに '//' が含まれず正しく保存されることを検証する
        $dir = $this->tempDir . '/';
        $generatedAt = new DateTimeImmutable('2026-12-17 21:00:00');
        $storage = new LocalFileReportStorage($dir);

        $destination = $storage->save('2026-12', $generatedAt, 'csv', "header\nrow\n");

        self::assertSame(
            $this->tempDir . '/report_2026-12_20261217_210000.csv',
            $destination->value
        );
    }

    public function testRejectsEmptyBaseDirectory(): void
    {
        // 空文字や空白のみのベースディレクトリを渡したときに InvalidArgumentException が投げられることを検証する
        $dir = '';

        $this->expectException(InvalidArgumentException::class);

        new LocalFileReportStorage($dir);
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        /** @var SplFileInfo $item */
        foreach ($iterator as $item) {
            if ($item->isDir()) {
                rmdir($item->getPathname());
            } else {
                unlink($item->getPathname());
            }
        }

        rmdir($directory);
    }
}
