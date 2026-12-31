<?php

declare(strict_types=1);

namespace App\Chapter02\Exception;

/**
 * プリミティブ型（string / int 等）や型ヒントなしのパラメータを解決できず、
 * 明示的引数もデフォルト値も存在しないときに送出される例外。
 */
final class UnresolvableParameterException extends ContainerException
{
}
