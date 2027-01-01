<?php

declare(strict_types=1);

namespace USDebt\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use USDebt\Controller\DownloadController;
use USDebt\Model\DebtEntry;
use USDebt\Service\CompareService;
use USDebt\Service\DebtSource;
use USDebt\Service\Html;
use USDebt\Service\Money;

/**
 * Totals above about $35.18 trillion, to the exact cent. Every expected string
 * here is written out by hand, never worked out by the code under test.
 */
final class MoneyTest extends TestCase
{
    private const OCTOBER = ['start_date' => '2026-10-13', 'end_date' => '2026-10-15'];
    private const WHOLE = ['start_date' => '2026-10-13', 'end_date' => '2026-11-09'];

    private static function source(): DebtSource
    {
        return FrontControllerTest::sourceOf(
            new DebtEntry('2026-10-13', 40343879238035.67),
            new DebtEntry('2026-10-15', 40388317675071.91),
            new DebtEntry('2026-11-02', 40865066749677.99),
            new DebtEntry('2026-11-09', 40902130961921.10),
        );
    }

    /** @param array<string, string> $query */
    private static function page(array $query): string
    {
        return FrontControllerTest::app(self::source())->handle($query, [])->body;
    }

    private static function cell(string $value): string
    {
        return '<dd class="num">' . $value . '</dd>';
    }

    public function testTableShowsTheExactCent(): void
    {
        $html = self::page(self::WHOLE);
        self::assertStringContainsString('<td class="currency">$40,902,130,961,921.10</td>', $html);
        self::assertStringContainsString('<td class="currency">$40,865,066,749,677.99</td>', $html);
    }

    public function testStatsAndChartSummaryShowTheExactCent(): void
    {
        $html = self::page(self::WHOLE);
        self::assertStringContainsString(self::cell('$40,902,130,961,921.10'), $html);
        self::assertStringContainsString(self::cell('+$558,251,723,885.43'), $html);
        self::assertStringContainsString('to $40,902,130,961,921.10 on Nov 9, 2026, a change of +$558,251,723,885.43.', $html);
    }

    /** Subtracting these two totals as floats gives ...036.23. */
    public function testChangeBetweenTwoTotalsIsExact(): void
    {
        $html = self::page(self::OCTOBER);
        self::assertStringContainsString(self::cell('+$44,438,437,036.24'), $html);
        self::assertStringContainsString('a change of +$44,438,437,036.24.', $html);
    }

    public function testCsvShowsTheExactCent(): void
    {
        $controller = new DownloadController(self::source(), new CompareService(), FrontControllerTest::clock());
        $csv = $controller->handle(self::WHOLE)->body;
        self::assertStringContainsString("2026-11-09,40902130961921.10\r\n", $csv);
        self::assertStringContainsString("2026-11-02,40865066749677.99\r\n", $csv);
    }

    /** @return array<string, array{float, string}> */
    public static function amounts(): array
    {
        return [
            'large total' => [40902130961921.10, '$40,902,130,961,921.10'],
            'near a whole dollar' => [40865066749677.99, '$40,865,066,749,677.99'],
            'negative' => [-40902130961921.10, '-$40,902,130,961,921.10'],
            'four digits' => [1234.5, '$1,234.50'],
            'three digits' => [999.0, '$999.00'],
            'million' => [-1000000.0, '-$1,000,000.00'],
            'small' => [0.07, '$0.07'],
            'zero' => [0.0, '$0.00'],
            'minus zero' => [-0.0, '$0.00'],
            'rounds to zero from below' => [-0.001, '$0.00'],
        ];
    }

    #[DataProvider('amounts')]
    public function testMoney(float $amount, string $expected): void
    {
        self::assertSame($expected, Html::money($amount));
    }

    public function testDecimalNeverWritesMinusZero(): void
    {
        self::assertSame('0.00', Money::decimal(-0.001));
        self::assertSame('-5.00', Money::decimal(-5.0));
    }

    public function testChange(): void
    {
        self::assertSame('$44,438,437,036.24', Html::money(Money::change(40343879238035.67, 40388317675071.91)));
        self::assertSame('-$44,438,437,036.24', Html::money(Money::change(40388317675071.91, 40343879238035.67)));
        self::assertSame('$36,734,257,975,337.43', Html::money(Money::change(4167872986583.67, 40902130961921.10)));
        // Per person amounts are not whole cents: plain subtraction, as before.
        self::assertSame(100000.009 - 100000.001, Money::change(100000.001, 100000.009));
    }
}
