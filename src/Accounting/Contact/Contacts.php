<?php

declare(strict_types=1);

namespace Sujip\Xero\Accounting\Contact;

use Sujip\Xero\Accounting\Attachments;
use Sujip\Xero\Accounting\History;
use Sujip\Xero\Client;
use Sujip\Xero\Concerns\BuildsQueries;
use Sujip\Xero\Contracts\PaginatesResults;
use Sujip\Xero\Contracts\DefinesScopes;
use Sujip\Xero\Support\PaginatedCollection;
use Sujip\Xero\Concerns\HasPagination;
use Sujip\Xero\Concerns\InteractsWithBindings;
use Sujip\Xero\Support\ResourceCollection;
use Sujip\Xero\Support\ScopeRequirements;
use Sujip\Xero\Support\Json;

final class Contacts implements PaginatesResults, DefinesScopes
{
    use BuildsQueries;
    use HasPagination;
    use InteractsWithBindings;

    public function __construct(
        private readonly Client $client
    ) {
    }

    public function scopes(): ScopeRequirements
    {
        return new ScopeRequirements(
            broad: ['accounting.contacts'],
            granular: ['accounting.contacts.read', 'accounting.contacts']
        );
    }

    public function where(string $expression, mixed ...$bindings): self
    {
        $clone = clone $this;
        $clone->query['where'] = $this->interpolateBindings($expression, $bindings);

        return $clone;
    }

    public function orderBy(string $field, string $direction = 'ASC'): self
    {
        $clone = clone $this;
        $clone->query['order'] = $field . ' ' . strtoupper($direction);

        return $clone;
    }

    public function includeArchived(bool $includeArchived = true): self
    {
        $clone = clone $this;
        $clone->query['includeArchived'] = $includeArchived ? 'true' : 'false';

        return $clone;
    }

    /**
     * @return ResourceCollection<Contact>
     */
    public function get(): ResourceCollection
    {
        $response = $this->client
            ->get('/api.xro/2.0/Contacts')
            ->withHeaders($this->queryHeaders())
            ->withQuery(array_merge($this->queryParameters(), $this->paginationQuery()))
            ->send();

        $payload = $response->json();
        $items = array_map(
            fn (array $contact): Contact => $this->mapContact($contact),
            Json::extractList($payload, 'Contacts')
        );

        return new ResourceCollection($items);
    }

    /**
     * @return PaginatedCollection<Contact>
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

        $items = $builder->get();

        return new PaginatedCollection(
            $items,
            $builder->currentPage(),
            $builder->currentPerPage(),
            [
                'path' => '/api.xro/2.0/Contacts',
            ]
        );
    }

    public function find(string $contactId): ?Contact
    {
        $response = $this->client
            ->get('/api.xro/2.0/Contacts/' . $contactId)
            ->send();

        $payload = $response->json();
        $contact = Json::extractFirst($payload, 'Contacts');

        return $contact !== null ? $this->mapContact($contact) : null;
    }

    public function findByContactNumber(string $contactNumber): ?Contact
    {
        $response = $this->client
            ->get('/api.xro/2.0/Contacts/' . $contactNumber)
            ->send();

        $payload = $response->json();
        $contact = Json::extractFirst($payload, 'Contacts');

        return $contact !== null ? $this->mapContact($contact) : null;
    }

    public function create(): Payload
    {
        return new Payload($this->client);
    }

    public function update(string $contactId): Payload
    {
        return (new Payload($this->client))->id($contactId);
    }

    public function history(string $contactId): History
    {
        return new History($this->client, '/api.xro/2.0/Contacts/' . $contactId . '/History');
    }

    public function attachments(string $contactId): Attachments
    {
        return new Attachments($this->client, '/api.xro/2.0/Contacts/' . $contactId . '/Attachments');
    }

    /**
     * @return ResourceCollection<CisSetting>
     */
    public function cisSettings(string $contactId): ResourceCollection
    {
        $payload = $this->client
            ->get('/api.xro/2.0/Contacts/' . $contactId . '/CISSettings')
            ->send()
            ->json();

        // The spec example wraps the list as "CISSetting" while the schema
        // declares "CISSettings" — accept both spellings.
        $settings = Json::extractList($payload, 'CISSettings');
        if ($settings === []) {
            $settings = Json::extractList($payload, 'CISSetting');
        }

        $items = array_map(
            static fn (array $setting): CisSetting => new CisSetting(
                isset($setting['CISEnabled']) ? (bool) $setting['CISEnabled'] : null,
                is_numeric($setting['Rate'] ?? null) ? (float) $setting['Rate'] : null,
                $setting
            ),
            $settings
        );

        return new ResourceCollection($items);
    }

    /**
     * Creates new records and updates existing ones in a single request. Each
     * returned record carries its own status and validation errors.
     *
     * @param list<Contact> $contacts
     * @return ResourceCollection<Contact>
     */
    public function saveMany(array $contacts, ?string $idempotencyKey = null): ResourceCollection
    {
        if ($contacts === []) {
            return new ResourceCollection([]);
        }

        $response = $this->client
            ->post('/api.xro/2.0/Contacts')
            ->withQuery(['summarizeErrors' => 'false'])
            ->withHeaders($idempotencyKey === null ? [] : ['Idempotency-Key' => $idempotencyKey])
            ->withJson([
                'Contacts' => array_map(
                    static fn (Contact $contact): array => $contact->toRequest(),
                    $contacts
                ),
            ])
            ->send();

        return new ResourceCollection(array_map(
            $this->mapContact(...),
            Json::extractList($response->json(), 'Contacts')
        ));
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function mapContact(array $payload): Contact
    {
        return (new Contact($this->client))->fill($payload);
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function mapAddress(array $payload): Address
    {
        return (new Address())->fill($payload);
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function mapPhone(array $payload): Phone
    {
        return (new Phone())->fill($payload);
    }
}
