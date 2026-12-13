<?php

declare(strict_types=1);

namespace App\Chapter01\Contract;

/**
 * レポート生成完了の通知手段を抽象化するインターフェース（OCP / DIP）。
 *
 * TODO: 以下を考えてメソッドを定義してください。
 * - 通知に必要な情報は何か？（例: メッセージ文字列だけか、あるいは `SalesReport` と保存先パスか）
 * - Webhook やログなど、通知チャネル固有の設定（URL等）がインターフェースに漏れていないか確認しましょう。
 */
interface NotifierInterface
{
    // TODO: 通知を送信するメソッドシグネチャを定義する
}
