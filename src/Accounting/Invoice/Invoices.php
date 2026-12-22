<?php

declare(strict_types=1);

namespace Sujip\Xero\Accounting\Invoice;

use InvalidArgumentException;
use Sujip\Xero\Client;
use Sujip\Xero\Concerns\BuildsQueries;
use Sujip\Xero\Concerns\HasPagination;
use Sujip\Xero\Concerns\InteractsWithBindings;
use Sujip\Xero\Contracts\DefinesScopes;
use Sujip\Xero\Contracts\PaginatesResults;
use Sujip\Xero\Support\PaginatedCollection;
use Sujip\Xero\Support\ResourceCollection;
use Sujip\Xero\Support\ScopeRequirements;
use Sujip\Xero\Support\Json;

final class Invoices implements PaginatesResults, DefinesScopes
{
    use BuildsQueries;
    use HasPagination;
    use InteractsWithBindings;

    public function __construct(
        private readonly Client $client
    ) {
    }

    public function create(): Draft
    {
        return new Draft($this->client);
    }

    public function update(string $invoiceId): Draft
    {
        return (new Draft($this->client))->id($invoiceId);
    }

    public function scopes(): ScopeRequirements
    {
        return new ScopeRequirements(
            broad: ['accounting.transactions'],
            granular: ['accounting.invoices.read', 'accounting.invoices']
        );
    }

    public function where(string $expression, mixed ...$bindings): self
    {
        $clone = clone $this;
        $clone->query['where'] = $this->interpolateBindings($expression, $bindings);

        return $clone;
    }

    /**
     * @return ResourceCollection<Invoice>
     */
    public function get(): ResourceCollection
    {
        $response = $this->client
            ->get('/api.xro/2.0/Invoices')
            ->withHeaders($this->queryHeaders())
            ->withQuery(array_merge($this->queryParameters(), $this->paginationQuery()))
            ->send();

        $payload = $response->json();
        $items = array_map(
            fn (array $invoice): Invoice => $this->mapInvoice($invoice),
            Json::extractList($payload, 'Invoices')
        );

        return new ResourceCollection($items);
    }

    /**
     * @return PaginatedCollection<Invoice>
     */
    public function paginate(?int $page = null, ?int $perPage = null): PaginatedCollection
    {
        $builder = $this;

        if ($page !== null) {
            $builder = $builder->page($page);
        }

        if ($perPage !== null) {
            $builder = $builder->perPage($perPage);
        }

        return new PaginatedCollection(
            $builder->get(),
            $builder->currentPage(),
            $builder->currentPerPage(),
            [
                'path' => '/api.xro/2.0/Invoices',
            ]
        );
    }

    public function find(string $invoiceId): ?Invoice
    {
        $response = $this->client
            ->get('/api.xro/2.0/Invoices/' . $invoiceId)
            ->send();

        $payload = $response->json();
        $invoice = Json::extractFirst($payload, 'Invoices');

        return $invoice !== null ? $this->mapInvoice($invoice) : null;
    }

    public function attachments(string $invoiceId): Attachments
    {
        return new Attachments($this->client, $invoiceId);
    }

    public function history(string $invoiceId): History
    {
        return new History($this->client, $invoiceId);
    }

    public function email(string $invoiceId, ?string $idempotencyKey = null): void
    {
        $this->client
            ->post('/api.xro/2.0/Invoices/' . $invoiceId . '/Email')
            ->withHeaders(array_merge(
                ['Content-Type' => 'application/json'],
                $idempotencyKey === null ? [] : ['Idempotency-Key' => $idempotencyKey]
            ))
            ->withBody('{}')
            ->send();
    }

    public function onlineInvoiceUrl(string $invoiceId): ?string
    {
        $payload = $this->client
            ->get('/api.xro/2.0/Invoices/' . $invoiceId . '/OnlineInvoice')
            ->send()
            ->json();

        $online = Json::extractFirst($payload, 'OnlineInvoices');
        $url = $online['OnlineInvoiceUrl'] ?? null;

        return is_string($url) ? $url : null;
    }

    public function pdf(string $invoiceId): string
    {
        $response = $this->client
            ->get('/api.xro/2.0/Invoices/' . $invoiceId)
            ->withHeaders(['Accept' => 'application/pdf'])
            ->send();

        return $response->body;
    }

    /**
     * Creates new records and updates existing ones in a single request. Each
     * returned record carries its own status and validation errors.
     *
     * @param list<Invoice> $invoices
     * @return ResourceCollection<Invoice>
     */
    public function saveMany(array $invoices, ?string $idempotencyKey = null): ResourceCollection
    {
        if ($invoices === []) {
            return new ResourceCollection([]);
        }

        $types = array_map(
            static fn (Invoice $invoice): ?string => $invoice->getType(),
            $invoices
        );

        if (in_array('ACCREC', $types, true) && in_array('ACCPAY', $types, true)) {
            throw new InvalidArgumentException('Invoices cannot mix ACCREC and ACCPAY records in one request.');
        }

        $response = $this->client
            ->post('/api.xro/2.0/Invoices')
            ->withQuery(['summarizeErrors' => 'false'])
            ->withHeaders($idempotencyKey === null ? [] : ['Idempotency-Key' => $idempotencyKey])
            ->withJson([
                'Invoices' => array_map(
                    static fn (Invoice $invoice): array => $invoice->toRequest(),
                    $invoices
                ),
            ])
            ->send();

        return new ResourceCollection(array_map(
            $this->mapInvoice(...),
            Json::extractList($response->json(), 'Invoices')
        ));
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function mapInvoice(array $payload): Invoice
    {
        return (new Invoice($this->client))->fill($payload);
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function mapLineItem(array $payload): LineItem
    {
        return (new LineItem())->fill($payload);
    }
}
