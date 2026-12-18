<?php

declare(strict_types=1);

namespace App\Chapter01\Infrastructure;

use App\Chapter01\Contract\ReportStorageInterface;
use App\Chapter01\Domain\ReportDestination;
use DateTimeImmutable;
use InvalidArgumentException;
use RuntimeException;

/**
 * レポートをローカルファイルシステムへ保存するストレージ実装。
*/
final readonly class LocalFileReportStorage implements ReportStorageInterface
{
    public function __construct(
        private string $baseDirectory,
    ) {
        if (trim($baseDirectory) === '') {
            throw new InvalidArgumentException('ディクトリ名が空文字またはスペースのみになっています。');
        }
    }

    public function save(
        string $yearMonth,
        DateTimeImmutable $generatedAt,
        string $extension,
        string $contents,
    ): ReportDestination {
        // ディレクトリ作成
        // すでにディレトリが存在しないかを確認し、ない場合は新規作成する
        if (!is_dir($this->baseDirectory)) {
                $isDirMaked = mkdir($this->baseDirectory, 0775, true);
                if ($isDirMaked === false) {
                    throw new RuntimeException("ディクレトリ作成に失敗しました。ディレクトリ名 : " . $this->baseDirectory);
                }
        }

        // ファイル書き込み
        $fileName = 'report_' . $yearMonth . '_' . $generatedAt->format('Ymd_His') . '.' . $extension;
        $filePath = rtrim($this->baseDirectory, '/') . '/' . $fileName;
        $isFileWritten = file_put_contents($filePath, $contents);
        if ($isFileWritten === false) {
            throw new RuntimeException('ファイルの書き込みに失敗しました。ファイル名 : ' . $filePath);
        }

        // ReportDestination 返却を実装する
        return new ReportDestination($filePath);
    }
}
