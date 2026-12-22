# Accounting

Covers the main Accounting API surface used in production integrations.

## Scopes

- `accounting.contacts.read` / `accounting.contacts`: contacts and contact groups
- `accounting.settings.read` / `accounting.settings`: accounts, items, tax rates, tracking categories, branding themes, organisations, users
- `accounting.invoices.read` / `accounting.invoices`: invoices, credit notes, linked transactions, quotes, purchase orders, repeating invoices
- `accounting.payments.read` / `accounting.payments`: payments, batch payments, overpayments, prepayments
- `accounting.banktransactions.read` / `accounting.banktransactions`: bank transactions, bank transfers
- `accounting.manualjournals.read` / `accounting.manualjournals`: manual journals
- `accounting.reports.*.read`: one scope for each report, for example `accounting.reports.balancesheet.read`
- `accounting.budgets.read`: budgets
- `accounting.journals.read`: journals
- `accounting.attachments.read` / `accounting.attachments`: attachments
- `paymentservices`: payment services, only for certified partners

Receipts and expense claims have no granular scope. They need the broad
`accounting.transactions` scope, which Xero retires on 13 September 2027. Apps
created on or after 2 March 2026 cannot request it.

## Bulk create and update

Contacts, invoices, and bank transactions have `saveMany()`. A record with an ID
is updated, and a record without one is created.

```php
use Sujip\Xero\Accounting\Contact\Contact;

$results = $xero->accounting()
    ->contacts()
    ->saveMany([
        (new Contact())->setName('Acme Pty Ltd'),
        (new Contact())->setContactID('contact-id')->setName('New name'),
    ]);

foreach ($results as $contact) {
    if ($contact->getStatusAttributeString() === 'ERROR') {
        $errors = $contact->getValidationErrors();
    }
}
```

One bad record does not stop the others. Check `getStatusAttributeString()` on
each result, because a failed record can still have an ID.

Invoice batches must contain only sales invoices (`ACCREC`) or only bills
(`ACCPAY`). Xero rejects a request that mixes both document types. Split mixed
work into separate `saveMany()` calls.

## Contacts

```php
$contacts = $xero->accounting()
    ->contacts()
    ->where('Name.Contains(:name)', name: 'Acme')
    ->orderBy('Name')
    ->page(1)
    ->get();

$contact = $xero->accounting()
    ->contacts()
    ->findByContactNumber('ACME-001');
```

```php
use Sujip\Xero\Accounting\Contact\Contact;

$contact = $xero->accounting()
    ->contacts()
    ->create()
    ->using(
        (new Contact())
            ->setName('Acme Pty Ltd')
            ->setEmailAddress('accounts@acme.test')
    )
    ->save();
```

```php
use Sujip\Xero\Accounting\Contact\Contact;

$updated = $xero->accounting()
    ->contacts()
    ->update('contact-id')
    ->using(
        (new Contact())
            ->setContactID('contact-id')
            ->setName('Acme Holdings Pty Ltd')
    )
    ->save();
```

```php
$contact = $xero->accounting()
    ->contacts()
    ->create()
    ->using(
        (new \Sujip\Xero\Accounting\Contact\Contact())
            ->setName('Acme Pty Ltd')
            ->addPhone(
                (new \Sujip\Xero\Accounting\Contact\Phone())
                    ->setPhoneType('DEFAULT')
                    ->setPhoneNumber('5551234')
            )
            ->addAddress(
                (new \Sujip\Xero\Accounting\Contact\Address())
                    ->setAddressType('STREET')
                    ->setAddressLine1('100 George Street')
                    ->setCity('Sydney')
            )
    )
    ->save();
```

## Invoices

Send sales invoices (`ACCREC`) and bills (`ACCPAY`) in separate requests. Xero
rejects a request that mixes them.

When an organisation reaches its daily limit for invoice emails, Xero currently
returns a 500, which throws `RequestException`. From 14 January 2027 it plans to
return a 429 instead, which throws `RateLimitException`. Handle both, and try
again after the limit resets.

```php
use Sujip\Xero\Accounting\Invoice\Invoice;
use Sujip\Xero\Accounting\Contact\Contact;
use Sujip\Xero\Accounting\Invoice\LineItem;

$invoice = $xero->accounting()
    ->invoices()
    ->create()
    ->using(
        (new Invoice())
            ->setType('ACCREC')
            ->setStatus('DRAFT')
            ->setContact(
                (new Contact())
                    ->setContactID('contact-id')
            )
            ->setReference('PO-1001')
            ->addLineItem(
                (new LineItem())
                    ->setDescription('Consulting')
                    ->setQuantity(2)
                    ->setUnitAmount(150)
            )
    )
    ->save();
```

```php
use Sujip\Xero\Accounting\Invoice\Invoice;

$updated = $xero->accounting()
    ->invoices()
    ->update('invoice-id')
    ->using(
        (new Invoice())
            ->setInvoiceID('invoice-id')
            ->setReference('PO-1002')
    )
    ->save();
```

```php
$pdf = $xero->accounting()
    ->invoices()
    ->pdf('invoice-id');
```

## Invoice totals and backorders

Invoice models expose `RoundingAmount` and `EnteredTotal` through
`getRoundingAmount()` and `getEnteredTotal()`. Their setters accept a number or
`null`. `toRequest()` includes these values and `SubTotal`, `TotalTax`, and `Total`
when set, including zero. A `null` value is omitted.

Xero must enable invoice rounding for the organisation. It applies to `ACCPAY`
and `ACCREC` invoices. For `SUBMITTED` and `AUTHORISED` invoices, send `SubTotal`,
`TotalTax`, and `Total` together. `RoundingAmount` must be between -0.10 and 0.10.
`EnteredTotal` is writable only while the invoice is `DRAFT`. These fields are
returned by create, update, and single-invoice requests, not invoice lists.

```php
$invoice = $xero->accounting()->invoices()->find('invoice-id');
$rounding = $invoice?->getRoundingAmount();
$entered = $invoice?->getEnteredTotal();
```

Invoice drafts support `allowBackorders()`, `unitDp()`, and `idempotencyKey()` on
both create and update requests. They return a new builder. Backorders remain
unset unless explicitly enabled or disabled.

```php
$saved = $xero->accounting()->invoices()->update('invoice-id')
    ->allowBackorders()
    ->unitDp(4)
    ->idempotencyKey('invoice-update-42')
    ->save();
```

Backorders apply to tracked inventory. Xero does not currently support them in
Canada or Singapore. Reuse an idempotency key only when retrying the same request.

Source: [Xero invoice schema and operations](https://github.com/XeroAPI/Xero-OpenAPI/blob/448060d7829cae23166a2e443be48c2f2422280f/xero_accounting.yaml).

## Invoice attachments

```php
$attachment = $xero->accounting()
    ->invoices()
    ->attachments('invoice-id')
    ->upload('invoice.pdf', $pdfBinary)
    ->mimeType('application/pdf')
    ->includeOnline()
    ->save();
```

```php
$binary = $xero->accounting()
    ->invoices()
    ->attachments('invoice-id')
    ->download('invoice.pdf', 'application/pdf');
```

## Invoice history

```php
$history = $xero->accounting()
    ->invoices()
    ->history('invoice-id')
    ->record('Invoice synced from back office');
```

## Invoice reminders

```php
$settings = $xero->accounting()
    ->invoiceReminders()
    ->settings();

$enabled = $settings->getEnabled();
```

## Payments

```php
use Sujip\Xero\Accounting\Account\Account;
use Sujip\Xero\Accounting\Payment\Payment;

$payment = $xero->accounting()
    ->payments()
    ->create()
    ->using(
        (new Payment())
            ->setInvoiceID('invoice-id')
            ->setAccount(
                (new Account())
                    ->setAccountID('account-id')
            )
            ->setDate('2026-03-25')
            ->setAmount(150)
            ->setReference('PAY-1001')
    )
    ->save();
```

Payments cannot be updated after creation. Use `delete()` to set a payment's
status to `DELETED`.

```php
$deleted = $xero->accounting()
    ->payments()
    ->delete('payment-id');
```

```php
$history = $xero->accounting()
    ->payments()
    ->history('payment-id')
    ->record('Payment reconciled');
```

## Receipts

```php
$receipt = $xero->accounting()
    ->receipts()
    ->create()
    ->contact('contact-id')
    ->user('user-id')
    ->lineItem('Taxi fare', 1, 45, '429')
    ->date('2026-10-14')
    ->status('DRAFT')
    ->save();
```

Use `update('receipt-id')` with the same methods to update a receipt.

```php
$attachment = $xero->accounting()
    ->receipts()
    ->attachments('receipt-id')
    ->upload('receipt.jpg', $binaryImage)
    ->mimeType('image/jpeg')
    ->save();
```

```php
$binary = $xero->accounting()
    ->receipts()
    ->attachments('receipt-id')
    ->download('receipt.jpg', 'image/jpeg');
```

```php
$receipt = $xero->accounting()
    ->receipts()
    ->find('receipt-id');

$contactId = $receipt?->getContact()?->getContactID();
```

## Accounts

```php
$accounts = $xero->accounting()
    ->accounts()
    ->where('Status == :status', status: 'ACTIVE')
    ->orderBy('Code')
    ->get();
```

```php
$account = $xero->accounting()
    ->accounts()
    ->create()
    ->using(
        (new \Sujip\Xero\Accounting\Account\Account())
            ->setCode('200')
            ->setName('Sales')
            ->setType('REVENUE')
            ->setDescription('Primary sales account')
    )
    ->save();
```

```php
$updated = $xero->accounting()
    ->accounts()
    ->update('account-id')
    ->using(
        (new \Sujip\Xero\Accounting\Account\Account())
            ->setAccountID('account-id')
            ->setName('Primary Sales')
    )
    ->save();
```

```php
$deleted = $xero->accounting()
    ->accounts()
    ->delete('account-id');
```

## Items

```php
$items = $xero->accounting()
    ->items()
    ->where('Code == :code', code: 'ABC123')
    ->unitDp(4)
    ->get();
```

```php
$item = $xero->accounting()
    ->items()
    ->create()
    ->using(
        (new \Sujip\Xero\Accounting\Item\Item())
            ->setCode('ABC123')
            ->setName('Widget')
            ->setDescription('Standard widget')
    )
    ->save();
```

```php
$xero->accounting()
    ->items()
    ->delete('item-id');
```

```php
$history = $xero->accounting()
    ->items()
    ->history('item-id')
    ->record('Item updated from ERP');
```

## Tax rates

```php
$taxRates = $xero->accounting()
    ->taxRates()
    ->where('Status == :status', status: 'ACTIVE')
    ->orderBy('Name')
    ->get();
```

```php
$taxRate = $xero->accounting()
    ->taxRates()
    ->create()
    ->using(
        (new \Sujip\Xero\Accounting\TaxRate\TaxRate())
            ->setTaxType('OUTPUT')
            ->setName('GST')
            ->addTaxComponent(
                (new \Sujip\Xero\Accounting\TaxRate\Component())
                    ->setName('GST')
                    ->setRate(15)
            )
    )
    ->save();
```

## Tracking categories

```php
$categories = $xero->accounting()
    ->trackingCategories()
    ->includeArchived()
    ->get();
```

```php
$category = $xero->accounting()
    ->trackingCategories()
    ->create()
    ->using(
        (new \Sujip\Xero\Accounting\TrackingCategory\TrackingCategory())
            ->setName('Region')
            ->addOption(
                (new \Sujip\Xero\Accounting\TrackingCategory\Option())
                    ->setName('APAC')
            )
    )
    ->save();
```

```php
$category = $xero->accounting()
    ->trackingCategories()
    ->create()
    ->name('Region')
    ->save();
```

## Currencies

```php
$currencies = $xero->accounting()
    ->currencies()
    ->get();
```

```php
$currency = $xero->accounting()
    ->currencies()
    ->create()
    ->using(
        (new \Sujip\Xero\Accounting\Currency\Currency())
            ->setCode('EUR')
            ->setDescription('Euro')
    )
    ->save();
```

## Branding themes

```php
$themes = $xero->accounting()
    ->brandingThemes()
    ->get();
```

## Organisation

```php
$organisation = $xero->accounting()
    ->organisations()
    ->current();
```

## Contact groups

```php
$groups = $xero->accounting()
    ->contactGroups()
    ->where('Status == :status', status: 'ACTIVE')
    ->get();
```

```php
$group = $xero->accounting()
    ->contactGroups()
    ->create()
    ->name('Strategic Partners')
    ->save()
    ->attachContacts('contact-id');
```

Remove every contact from a group:

```php
$xero->accounting()
    ->contactGroups()
    ->contacts('group-id')
    ->removeAll();
```

## Users

```php
$users = $xero->accounting()
    ->users()
    ->where('IsSubscriber == :sub', sub: true)
    ->orderBy('LastName')
    ->get();
```

## Credit notes

`CreditNote::setSentToContact(true)` includes `SentToContact` in create and update
requests. `false` is sent explicitly; `null` omits the field. This records the
sent flag. It does not send an email.

```php
$creditNotes = $xero->accounting()
    ->creditNotes()
    ->where('Status == :status', status: 'AUTHORISED')
    ->get();
```

```php
$creditNote = $xero->accounting()
    ->creditNotes()
    ->create()
    ->using(
        (new \Sujip\Xero\Accounting\CreditNote\CreditNote())
            ->setType('ACCRECCREDIT')
            ->setContact(
                (new \Sujip\Xero\Accounting\Contact\Contact())
                    ->setContactID('contact-id')
            )
            ->setReference('CN-1001')
            ->addLineItem(
                (new \Sujip\Xero\Accounting\Invoice\LineItem())
                    ->setDescription('Adjustment')
                    ->setQuantity(1)
                    ->setUnitAmount(50)
            )
    )
    ->save();
```

```php
$attachments = $xero->accounting()
    ->creditNotes()
    ->attachments('credit-note-id')
    ->get();
```

```php
$binary = $xero->accounting()
    ->creditNotes()
    ->attachments('credit-note-id')
    ->downloadById('attachment-id', 'application/pdf');
```

```php
$history = $xero->accounting()
    ->creditNotes()
    ->history('credit-note-id')
    ->record('Credit note synced from ERP');
```

```php
$pdf = $xero->accounting()
    ->creditNotes()
    ->pdf('credit-note-id');
```

## Bank transactions

Use `references('Deposit A', 'Deposit B')` to filter by the API's `References`
query parameter. Each call returns a new query builder.

```php
$transactions = $xero->accounting()
    ->bankTransactions()
    ->where('Status == :status', status: 'AUTHORISED')
    ->get();
```

```php
$transaction = $xero->accounting()
    ->bankTransactions()
    ->create()
    ->using(
        (new \Sujip\Xero\Accounting\BankTransaction\BankTransaction())
            ->setType('SPEND')
            ->setContact(
                (new \Sujip\Xero\Accounting\Contact\Contact())
                    ->setContactID('contact-id')
            )
            ->setBankAccount(
                (new \Sujip\Xero\Accounting\BankTransaction\BankAccount())
                    ->setAccountID('account-id')
            )
            ->setReference('BT-1001')
            ->addLineItem(
                (new \Sujip\Xero\Accounting\Invoice\LineItem())
                    ->setDescription('Office supplies')
                    ->setQuantity(1)
                    ->setUnitAmount(25)
            )
    )
    ->save();
```

## Bank transfers

```php
$bankTransfers = $xero->accounting()
    ->bankTransfers()
    ->where('Amount > :amount', amount: 100)
    ->get();
```

```php
$bankTransfer = $xero->accounting()
    ->bankTransfers()
    ->create()
    ->fromBankAccount('bank-account-a')
    ->toBankAccount('bank-account-b')
    ->amount(400)
    ->reference('Daily sweep')
    ->save();
```

## Linked transactions

```php
$links = $xero->accounting()
    ->linkedTransactions()
    ->sourceTransaction('source-id')
    ->status('ACTIVE')
    ->get();
```

```php
$link = $xero->accounting()
    ->linkedTransactions()
    ->create()
    ->sourceTransaction('source-id')
    ->targetTransaction('target-id')
    ->contact('contact-id')
    ->save();
```

## Overpayments

```php
$overpayments = $xero->accounting()
    ->overpayments()
    ->where('Status == :status', status: 'AUTHORISED')
    ->get();
```

## Prepayments

Use `references('Deposit A', 'Deposit B')` and
`invoiceNumbers('INV-101', 'INV-102')` to filter by the API's `References` and
`InvoiceNumbers` parameters. Values are sent as comma-separated lists.

```php
$prepayments = $xero->accounting()
    ->prepayments()
    ->where('Status == :status', status: 'AUTHORISED')
    ->get();
```

## Batch payments

```php
$batchPayments = $xero->accounting()
    ->batchPayments()
    ->where('Status == :status', status: 'AUTHORISED')
    ->get();
```

```php
$batchPayment = $xero->accounting()
    ->batchPayments()
    ->create()
    ->account('account-id')
    ->reference('BATCH-1001')
    ->payment('invoice-id', 75)
    ->save();
```

```php
$deleted = $xero->accounting()
    ->batchPayments()
    ->delete('batch-payment-id');

$deletedMany = $xero->accounting()
    ->batchPayments()
    ->deleteMany(['batch-payment-1', 'batch-payment-2']);
```

## Manual journals

```php
$manualJournals = $xero->accounting()
    ->manualJournals()
    ->where('Status == :status', status: 'POSTED')
    ->get();
```

```php
$manualJournal = $xero->accounting()
    ->manualJournals()
    ->create()
    ->narration('Month end adjustments')
    ->line(100, '200', true)
    ->line(100, '300', false)
    ->save();
```

```php
$binary = $xero->accounting()
    ->manualJournals()
    ->attachments('manual-journal-id')
    ->download('journal.pdf', 'application/pdf');
```

## Purchase orders

```php
$purchaseOrders = $xero->accounting()
    ->purchaseOrders()
    ->where('Status == :status', status: 'AUTHORISED')
    ->get();
```

```php
$purchaseOrder = $xero->accounting()
    ->purchaseOrders()
    ->create()
    ->using(
        (new \Sujip\Xero\Accounting\PurchaseOrder\PurchaseOrder())
            ->setContact(
                (new \Sujip\Xero\Accounting\Contact\Contact())
                    ->setContactID('contact-id')
            )
            ->setReference('PO-REF')
            ->addLineItem(
                (new \Sujip\Xero\Accounting\Invoice\LineItem())
                    ->setDescription('Hardware')
                    ->setQuantity(1)
                    ->setUnitAmount(250)
            )
    )
    ->save();
```

```php
$attachment = $xero->accounting()
    ->purchaseOrders()
    ->attachments('purchase-order-id')
    ->upload('purchase-order.pdf', $pdfBinary)
    ->mimeType('application/pdf')
    ->includeOnline()
    ->save();
```

```php
$binary = $xero->accounting()
    ->purchaseOrders()
    ->attachments('purchase-order-id')
    ->downloadById('attachment-id', 'application/pdf');
```

## Quotes

```php
$quotes = $xero->accounting()
    ->quotes()
    ->where('Status == :status', status: 'DRAFT')
    ->get();
```

```php
$quote = $xero->accounting()
    ->quotes()
    ->create()
    ->using(
        (new \Sujip\Xero\Accounting\Quote\Quote())
            ->setContact(
                (new \Sujip\Xero\Accounting\Contact\Contact())
                    ->setContactID('contact-id')
            )
            ->setTitle('Website redesign')
            ->addLineItem(
                (new \Sujip\Xero\Accounting\Invoice\LineItem())
                    ->setDescription('Design sprint')
                    ->setQuantity(1)
                    ->setUnitAmount(1200)
            )
    )
    ->save();
```

```php
$pdf = $xero->accounting()
    ->quotes()
    ->pdf('quote-id');
```

```php
$receipts = $xero->accounting()
    ->receipts()
    ->where('Status == :status', status: 'DRAFT')
    ->unitDp(4)
    ->get();
```

## Repeating invoices

```php
$repeatingInvoices = $xero->accounting()
    ->repeatingInvoices()
    ->where('Status == :status', status: 'DRAFT')
    ->get();
```

```php
$repeatingInvoice = $xero->accounting()
    ->repeatingInvoices()
    ->create()
    ->type('ACCREC')
    ->contact('contact-id')
    ->reference('RI-1001')
    ->lineItem('Monthly support', 1, 99)
    ->save();
```

## Payment services

```php
$services = $xero->accounting()
    ->paymentServices()
    ->get();

$firstService = $services->first();
$serviceName = $firstService?->getPaymentServiceName();
$payNowText = $firstService?->getPayNowText();
```

```php
$service = $xero->accounting()
    ->paymentServices()
    ->create()
    ->name('Stripe')
    ->url('https://example.test/pay')
    ->payNowText('Pay online')
    ->save();
```

## Expense claims

```php
$claims = $xero->accounting()
    ->expenseClaims()
    ->where('Status == :status', status: 'SUBMITTED')
    ->get();

$firstClaim = $claims->first();
$claimId = $firstClaim?->getExpenseClaimID();
$status = $firstClaim?->getStatus();
```

```php
$claim = $xero->accounting()
    ->expenseClaims()
    ->create()
    ->employee('user-id') // the Xero User ID of the claimant
    ->receipt('receipt-id')
    ->status('DRAFT')
    ->save();
```

## Journals

```php
$journals = $xero->accounting()
    ->journals()
    ->offset(1200)
    ->paymentsOnly()
    ->get();
```

```php
$journal = $xero->accounting()
    ->journals()
    ->number(1251);

$journalId = $journal?->getJournalID();
$journalNumber = $journal?->getJournalNumber();
```

## Reports

```php
$reports = $xero->accounting()
    ->reports()
    ->list();

$firstReport = $reports->first();
$reportName = $firstReport?->getReportName();
$reportType = $firstReport?->getReportType();
```

```php
$profitAndLoss = $xero->accounting()
    ->reports()
    ->profitAndLoss([
        'fromDate' => new DateTimeImmutable('2026-01-01'),
        'toDate' => new DateTimeImmutable('2026-03-25'),
    ]);

$titles = $profitAndLoss?->getReportTitles();
$rows = $profitAndLoss?->getRows();
$fields = $profitAndLoss?->getFields();
```
