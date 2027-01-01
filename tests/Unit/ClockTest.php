<?php

declare(strict_types=1);

namespace USDebt\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use USDebt\Controller\DownloadController;
use USDebt\Controller\FrontController;
use USDebt\Controller\USDebtController;
use USDebt\Model\DebtEntry;
use USDebt\Service\Clock;
use USDebt\Service\CompareService;

/**
 * The clock behind "today": the real one unless a test pins it.
 */
final class ClockTest extends TestCase
{
    private static function realNewYorkDay(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone('America/New_York')))->format('Y-m-d');
    }

    public function testTheDefaultIsTheRealTodayInNewYork(): void
    {
        $before = self::realNewYorkDay();
        $today = (new Clock())->today();
        $after = self::realNewYorkDay();

        self::assertContains($today->format('Y-m-d'), [$before, $after]); // two values only across midnight
        self::assertSame('00:00:00', $today->format('H:i:s'));
        self::assertSame('America/New_York', $today->getTimezone()->getName());
        self::assertEqualsWithDelta(time(), (new Clock())->now()->getTimestamp(), 5);
    }

    public function testAPageWithNoClockGivenUsesTheRealToday(): void
    {
        $app = new FrontController(new USDebtController(FrontControllerTest::source(), new CompareService()));
        $before = self::realNewYorkDay();
        $html = $app->handle([], [])->body;
        $after = self::realNewYorkDay();

        self::assertSame(1, preg_match('#id="end_date" name="end_date" min="1993-01-04" max="([0-9-]+)"#', $html, $m));
        self::assertContains($m[1], [$before, $after]);
    }

    public function testAPinnedMomentIsReadInNewYork(): void
    {
        // 03:00 UTC on Jan 1 is still Dec 31 in New York.
        $clock = new Clock(new DateTimeImmutable('2031-01-01T03:00:00', new DateTimeZone('UTC')));

        self::assertSame('2030-12-31 00:00:00', $clock->today()->format('Y-m-d H:i:s'));
        self::assertSame('2030-12-31 22:00:00', $clock->now()->format('Y-m-d H:i:s'));
    }

    public function testThePageAndTheDownloadFollowThePinnedDay(): void
    {
        $source = FrontControllerTest::sourceOf(new DebtEntry('2030-03-01', 5.0e13), new DebtEntry('2030-03-15', 5.1e13));
        $clock = FrontControllerTest::clock('2030-03-31');

        $app = new FrontController(new USDebtController($source, new CompareService(), clock: $clock));
        $html = $app->handle([], [])->body;
        self::assertStringContainsString('max="2030-03-31"', $html);
        self::assertStringContainsString('value="2030-02-28"', $html, 'the default range starts a month earlier');
        self::assertStringContainsString("\u{00A9} 2026\u{2013}2030 ", $html);

        $csv = (new DownloadController($source, new CompareService(), $clock))->handle([]);
        self::assertSame(200, $csv->status);
        self::assertStringContainsString('our-us-debt_2030-02-28_to_2030-03-31.csv', $csv->headers['Content-Disposition']);
    }
}
