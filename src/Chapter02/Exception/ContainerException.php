<?php

declare(strict_types=1);

namespace App\Chapter02\Exception;

use RuntimeException;

/**
 * 第2章の DI コンテナが送出するすべての例外の基底クラス。
 *
 * 原因別の専用例外クラスを継承させることで、呼び出し側は
 * 「個別の原因で catch」することも「ContainerException で一括 catch」することもできます。
 */
class ContainerException extends RuntimeException
{
}
