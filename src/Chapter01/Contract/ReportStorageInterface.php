<?php

declare(strict_types=1);

namespace App\Chapter01\Contract;

use DateTimeImmutable;

/**
 * 整形済みレポートの保存先を抽象化するインターフェース（DIP）。
 *
 * TODO: 以下を考えてメソッドを定義してください。
 * - 入力として何を受け取り（例: ファイル名と内容、または年月・日時・拡張子・内容）、何を返すか（例: 保存先パスや識別子 `string`）。
 * - 「ディレクトリ作成やファイル書き込み」といったローカルFS固有の知識をインターフェース名や引数に漏らさないようにしましょう。
 */
interface ReportStorageInterface
{
    // TODO: レポートを保存するメソッドシグネチャを定義する
    public function save(string $yearMonth, DateTimeImmutable $generatedAt, string $extension, string $contents): string;
}
