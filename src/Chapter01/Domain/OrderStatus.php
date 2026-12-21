<?php

declare(strict_types=1);

namespace App\Chapter01\Domain;

/**
 * 注文ステータスを表す Backed Enum。
 *
 */
enum OrderStatus: string
{
    case Completed = 'completed';
    case Pending = 'pending';
    case Cancelled = 'cancelled';
}
