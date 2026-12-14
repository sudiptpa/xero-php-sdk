<?php

declare(strict_types=1);

namespace Sujip\Xero\Tests\Accounting;

use PHPUnit\Framework\TestCase;
use Sujip\Xero\Accounting\Invoice\Invoice;
use Sujip\Xero\Http\FakeTransport;
use Sujip\Xero\Http\Response;
use Sujip\Xero\Xero;

final class InvoicesBulkSaveTest extends TestCase
{
    public function test_it_saves_many_records_and_keeps_errors_per_record(): void
    {
        $transport = (new FakeTransport())->push(new Response(200, body: json_encode([
            'Invoices' => [
                ['InvoiceID' => 'first', 'StatusAttributeString' => 'OK'],
                ['StatusAttributeString' => 'ERROR', 'ValidationErrors' => [['Message' => 'Missing details']]],
            ],
        ], JSON_THROW_ON_ERROR)));

        $results = Xero::withAccessToken('token', $transport)->tenant('tenant-123')
            ->accounting()->invoices()
            ->saveMany([(new Invoice())->setInvoiceID('first'), new Invoice()], 'key-1')
            ->all();

        $request = $transport->requests()[0];
        self::assertSame('POST', $request->method);
        self::assertSame('/api.xro/2.0/Invoices', $request->path);
        self::assertSame('false', $request->query['summarizeErrors']);
        self::assertSame('key-1', $request->headers['Idempotency-Key']);
        self::assertIsArray($request->json);
        self::assertIsArray($request->json['Invoices']);
        self::assertCount(2, $request->json['Invoices']);
        self::assertCount(2, $results);
        self::assertSame('first', $results[0]->getInvoiceID());
        self::assertSame('ERROR', $results[1]->getStatusAttributeString());
        self::assertSame('Missing details', $results[1]->getValidationErrors()[0]->getMessage());
    }

    public function test_it_sends_nothing_for_an_empty_list(): void
    {
        $transport = new FakeTransport();

        $results = Xero::withAccessToken('token', $transport)->tenant('tenant-123')
            ->accounting()->invoices()->saveMany([]);

        self::assertSame([], $results->all());
        self::assertSame([], $transport->requests());
    }
}
