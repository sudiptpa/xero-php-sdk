<?php

declare(strict_types=1);

namespace Sujip\Xero\Tests\Accounting;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sujip\Xero\Contracts\DefinesScopes;
use Sujip\Xero\Http\FakeTransport;
use Sujip\Xero\Xero;

final class ScopesTest extends TestCase
{
    /**
     * @param list<string> $expected
     */
    #[DataProvider('granularScopes')]
    public function test_it_reports_the_granular_scopes_for_a_resource(string $resource, array $expected): void
    {
        $accounting = Xero::withAccessToken('token', new FakeTransport())->tenant('tenant-123')->accounting();

        $instance = $accounting->{$resource}();

        self::assertInstanceOf(DefinesScopes::class, $instance);
        self::assertSame($expected, $instance->scopes()->granular);
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function granularScopes(): iterable
    {
        yield 'accounts' => ['accounts', ['accounting.settings.read', 'accounting.settings']];
        yield 'batchPayments' => ['batchPayments', ['accounting.payments.read', 'accounting.payments']];
        yield 'quotes' => ['quotes', ['accounting.invoices.read', 'accounting.invoices']];
        yield 'purchaseOrders' => ['purchaseOrders', ['accounting.invoices.read', 'accounting.invoices']];
        yield 'payments' => ['payments', ['accounting.payments.read', 'accounting.payments']];
        yield 'overpayments' => ['overpayments', ['accounting.payments.read', 'accounting.payments']];
        yield 'prepayments' => ['prepayments', ['accounting.payments.read', 'accounting.payments']];
        yield 'manualJournals' => ['manualJournals', ['accounting.manualjournals.read', 'accounting.manualjournals']];
        yield 'linkedTransactions' => ['linkedTransactions', ['accounting.invoices.read', 'accounting.invoices']];
        yield 'creditNotes' => ['creditNotes', ['accounting.invoices.read', 'accounting.invoices']];
        yield 'invoices' => ['invoices', ['accounting.invoices.read', 'accounting.invoices']];
        yield 'repeatingInvoices' => ['repeatingInvoices', ['accounting.invoices.read', 'accounting.invoices']];
        yield 'bankTransactions' => ['bankTransactions', ['accounting.banktransactions.read', 'accounting.banktransactions']];
        yield 'bankTransfers' => ['bankTransfers', ['accounting.banktransactions.read', 'accounting.banktransactions']];
        yield 'receipts' => ['receipts', []];
        yield 'expenseClaims' => ['expenseClaims', []];
        yield 'reports' => ['reports', [
            'accounting.reports.aged.read',
            'accounting.reports.balancesheet.read',
            'accounting.reports.banksummary.read',
            'accounting.reports.budgetsummary.read',
            'accounting.reports.executivesummary.read',
            'accounting.reports.profitandloss.read',
            'accounting.reports.taxreports.read',
            'accounting.reports.tenninetynine.read',
            'accounting.reports.trialbalance.read',
        ]];
    }
}
