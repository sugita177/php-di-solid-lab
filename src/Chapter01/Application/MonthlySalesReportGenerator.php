<?php

declare(strict_types=1);

namespace App\Chapter01\Application;

use App\Chapter01\Contract\ClockInterface;
use App\Chapter01\Contract\NotifierInterface;
use App\Chapter01\Contract\OrderProviderInterface;
use App\Chapter01\Contract\ReportFormatterInterface;
use App\Chapter01\Contract\ReportStorageInterface;
use App\Chapter01\Domain\SalesReportCalculator;

/**
 * 月次売上レポート生成のユースケースを調整するサービスクラス（オーケストレータ）。
 *
*/
final readonly class MonthlySalesReportGenerator
{
    public function __construct(
        private OrderProviderInterface $orderProvider,
        private SalesReportCalculator $calculator,
        private ReportStorageInterface $storage,
        private NotifierInterface $notifier,
        private ClockInterface $clock
    ) {}

    public function generate(string $yearMonth, ReportFormatterInterface $formatter): GeneratedReport
    {
        $orders = $this->orderProvider->getByMonth($yearMonth);
        $report = $this->calculator->calculate($yearMonth, $orders);
        $now = $this->clock->now();
        $destination = $this->storage->save($yearMonth, $now, $formatter->extension(), $formatter->format($report));
        $this->notifier->notifyReportGenerated($report, $destination);
        
        return new GeneratedReport($report, $destination);
    }
}
