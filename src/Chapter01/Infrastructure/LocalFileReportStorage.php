<?php

declare(strict_types=1);

namespace App\Chapter01\Infrastructure;

use App\Chapter01\Contract\ReportStorageInterface;
use App\Chapter01\Domain\ReportDestination;
use DateTimeImmutable;
use LogicException;

/**
 * レポートをローカルファイルシステムへ保存するストレージ実装。
 *
 * TODO: 以下を考えて実装してください。
 * - コンストラクタで保存先ベースディレクトリ（`string $baseDirectory`）を受け取ることで、
 *   本番は `/tmp/sales-reports`、テスト時は一時ディレクトリを注入できるようにします。
 * - 末尾のスラッシュ有無に依存しないよう `rtrim($baseDirectory, '/')` などで正規化すると安全です。
 * - ディレクトリが存在しない場合は `mkdir(..., 0775, true)` で作成し、失敗時は `RuntimeException`。
 * - ファイル名は `report_{yearMonth}_{Ymd_His}.{extension}` として保存し、
 *   `new ReportDestination($outputPath)` を返します。
 */
final readonly class LocalFileReportStorage implements ReportStorageInterface
{
    public function __construct(
        private string $baseDirectory,
    ) {
        // TODO: 空文字禁止などのガードが必要か検討する
    }

    public function save(
        string $yearMonth,
        DateTimeImmutable $generatedAt,
        string $extension,
        string $contents,
    ): ReportDestination {
        // TODO: ディレクトリ作成・ファイル書き込み・ReportDestination 返却を実装する
        throw new LogicException('TODO: implement LocalFileReportStorage::save()');
    }
}
