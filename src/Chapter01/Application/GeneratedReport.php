<?php

declare(strict_types=1);

namespace App\Chapter01\Application;

use App\Chapter01\Domain\ReportDestination;
use App\Chapter01\Domain\SalesReport;

final class GeneratedReport
{
    public function __construct(
        public readonly SalesReport $report,
        public readonly ReportDestination $destination,
    ) {}
}