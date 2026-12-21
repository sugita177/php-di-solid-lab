<?php

declare(strict_types=1);

namespace Tests\Chapter01;

use App\Chapter01\MonthlySalesReportFactory;
use App\Chapter01\Application\MonthlySalesReportGenerator;
use PHPUnit\Framework\TestCase;
use InvalidArgumentException;
use App\Chapter01\Infrastructure\CsvReportFormatter;
use App\Chapter01\Infrastructure\JsonReportFormatter;

/**
 * MonthlySalesReportFactory（コンポジションルート）の配線テスト。
 */
final class MonthlySalesReportFactoryTest extends TestCase
{
    public function testCreatesGeneratorForLogAndWebhookChannels(): void
    {
        // 1. new MonthlySalesReportFactory() を生成
        // 2. notifyChannel = 'log' と 'webhook'（有効なURL指定）の両方で createGenerator() を呼び、
        //    MonthlySalesReportGenerator のインスタンスが返ることを assertInstanceOf で検証する
        $reportFactory = new MonthlySalesReportFactory();
        $logGenerator = $reportFactory->createGenerator('https://example.com', 'token', 'dir', 'log', '');
        $webhookGenerator = $reportFactory->createGenerator('https://example.com', 'token', 'dir', 'webhook', 'http://example.com');

        self::assertInstanceOf(MonthlySalesReportGenerator::class, $logGenerator);
        self::assertInstanceOf(MonthlySalesReportGenerator::class, $webhookGenerator);
    }

    public function testRejectsEmptyWebhookUrlWhenChannelIsWebhook(): void
    {
        // notifyChannel = 'webhook' なのに $webhookUrl が空文字のとき、
        // InvalidArgumentException が投げられることを検証する
        $reportFactory = new MonthlySalesReportFactory();
        $this->expectException(InvalidArgumentException::class);
        $reportFactory->createGenerator('https://example.com', 'token', 'dir', 'webhook', '');
    }

    public function testRejectsUnsupportedNotificationChannel(): void
    {
        // notifyChannel に未知の値（例: 'email'）を渡したとき、
        // InvalidArgumentException が投げられることを検証する
        $reportFactory = new MonthlySalesReportFactory();
        $this->expectException(InvalidArgumentException::class);
        $reportFactory->createGenerator('https://example.com', 'token', 'dir', 'email', '');
    }

    public function testCreatesFormattersAndRejectsUnsupportedFormat(): void
    {
        // 1. createFormatter('csv') が CsvReportFormatter のインスタンスを返すこと
        // 2. createFormatter('json') が JsonReportFormatter のインスタンスを返すこと
        // 3. createFormatter('xml') など未知の形式なら InvalidArgumentException が投げられること
        $reportFactory = new MonthlySalesReportFactory();
        self::assertInstanceOf(CsvReportFormatter::class, $reportFactory->createFormatter('csv'));
        self::assertInstanceOf(JsonReportFormatter::class, $reportFactory->createFormatter('json'));
        $this->expectException(InvalidArgumentException::class);
        $reportFactory->createFormatter('xml');
    }
}
