<?php

declare(strict_types=1);

namespace App\Chapter02\Exception;

/**
 * バインディング未登録のインターフェースや抽象クラスなど、
 * インスタンス化できない型を解決しようとしたときに送出される例外。
 */
final class NotInstantiableException extends ContainerException
{
}
