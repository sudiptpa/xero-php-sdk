# Changelog

All notable changes to this package are documented here.

## 6.0.0 (Unreleased)

### Added

- Added `Budget::getCreatedIn()` to show which Xero tool created a budget.
- Added `contacts($groupId)->removeAll()` to empty a contact group.
- Added PHP 8.6 support.
- Added `saveMany()` to create or update many contacts, invoices, or bank transactions in one request.

### Fixed

- `scopes()->granular` now lists Xero's current scope names for Accounting resources. Broad scopes stop working on 13 September 2027.
- `scopes()` on reports now puts the old `accounting.reports.read` scope under `broad`.
- Invoice `saveMany()` rejects mixed `ACCREC` and `ACCPAY` batches before sending them to Xero.

### Removed

- Removed `unitAmount` and `notes` from budget balances. Xero no longer defines them.

## 5.1.0 (2026-11-05)

### Added

- Added the account creation date to Accounting accounts.

## 5.0.0 (2026-10-29)

### Added

- Added create and update support for Accounting receipts.
- Added delete support for accounts, items, tracking categories, payments, and batch payments.
- Added lookup by contact number and typed Accounting report rows, cells, fields, and attributes.
- Added the missing Accounting attachment metadata and update calls.
- Added the remaining AU, NZ, and UK payroll request fields from the Xero schemas.
- Added typed UK payslip line items, payslip paging, timesheet filters, leave type lookup, and settings accounts.

### Fixed

- Corrected Accounting create and update HTTP methods, endpoint paths, request bodies, response shapes, and field names.
- Corrected AU, NZ, and UK payroll request fields and response models.
- Made an asset status mandatory when listing assets, as required by Xero.

### Removed

- Replaced AU Payroll Timesheets V1 with V2. This removes V1 filters, the whole-timesheet update call, and legacy fields, and requires a major release.
- Removed the retired Accounting Employees API.
- Removed payment updates and UK pay-run creation because Xero does not provide those operations.
- Removed fields that are not present in the Xero schemas from Accounting currencies, invoice reminders, and AU leave applications.

## 4.0.0 (2026-09-16)

Add invoice rounding fields and writable totals, credit note delivery flags,
invoice backorder options, and reference filters for bank transactions and
prepayments. Document payment webhook events and UK off-payroll worker status.
Add AU Pay Items creation, AU payslip updates, and AU super fund updates.
Add NZ and UK payroll create helpers for leave types and pay run calendars,
NZ reimbursement helpers, and the UK settings reader. Correct AU payroll
request bodies, response parsing, and date filters. Reorganize docs into guides
and reference pages, and move generic concerns and contracts to top-level
namespaces for 4.0.0.

## 3.2.0 (2026-08-15)

Xero updated the Accounting OpenAPI spec (16.1.0 to 17.0.0), adding two new fields to
Item. Additive, no change to existing method signatures.

### Added

- `Item`: `getQuantityAvailable()`, `getQuantityOnBackOrder()` (read only, reported by Xero alongside `QuantityOnHand`)

## 3.1.0 (2026-07-15)

Xero updated the Accounting OpenAPI spec (16.0.0 to 16.1.0), adding a new field and new
bank transfer operations. These are additive and do not change existing method signatures.

### Added

- `Invoice`, `CreditNote`, `Payment`, `Overpayment`, `Prepayment`: `getUpdatedDateUTCString()`, an ISO-8601 formatted version of `UpdatedDateUTC`
- `BankTransfer`: `getStatus()`, `getFromTracking()`, `getToTracking()` (tracking categories on the source and destination accounts)
- `BankTransfers`: `delete($id)` to soft-delete a single transfer, `deleteMany($ids)` to soft-delete several at once, and `includeDeleted()` to include deleted transfers in `get()`

## 3.0.0 (2026-06-19)

### Added

New endpoints and resources. These are additive and do not change existing method signatures.

- `Accounting`:
  - `Budgets`: `budgets()` with `get()`, `find()`, and `dateFrom`/`dateTo` filters, under `accounting.budgets.read`
  - `Invoices`: `email()` to send an invoice to the contact; `onlineInvoiceUrl()` for the shareable link (both on the `Invoices` resource and a bound `Invoice`)
  - `Allocations` on credit notes, overpayments, and prepayments (create with `PUT`, remove with `DELETE`)
  - `attachments()` on accounts, bank transactions, bank transfers, contacts, quotes, and repeating invoices (list, download by file name or attachment id, create, update)
  - `history()` on contacts, bank transfers, expense claims, quotes, overpayments, prepayments, and repeating invoices
  - `LinkedTransactions`: `find()`, `update()`, and `delete()` by id
  - `TrackingCategories`: add, rename, and delete options
  - `Users::find()` by id, `Organisations::actions()`, and contact and organisation CIS settings reads
  - `BrandingThemes`: list and add payment services
  - `Accounting::setup()` to post the conversion date and opening balances
- `Payroll AU`:
  - `LeaveApplications::v2()`, which also returns pending leave requests
- `Payroll NZ`:
  - `Deductions`, `EarningsRates`, and `Superannuations` pay items (list, find, create)
  - `PaySlips`: list by pay run, find by id, and update line items
- `Payroll UK`:
  - `Deductions`, `EarningsRates`, `Benefits`, and `EarningsOrders` pay items (`EarningsOrders` is read-only)
  - employee opening balances: `openingBalances()`, `createOpeningBalances()`, `updateOpeningBalances()`
  - statutory sick leave: `statutoryLeaves()->findSick()` and `createSick()`
- `Payroll NZ` and `Payroll UK`:
  - timesheet lines: create, update, and delete a line on a timesheet
  - employee pay template earnings: list, create, update, delete, and bulk create

### Fixed

These are bug fixes against the official Xero OpenAPI specs. The affected calls previously 404'd, returned empty data, or sent a payload Xero ignores. They change method signatures and serialized payloads, so they are breaking. See `UPGRADE.md` for the full list of affected methods.

- `AppStore`: every call now goes to `https://api.xero.com/appstore/2.0/...` (was `https://api.xero.com/subscriptions/...`, a 404 for every request)
- `AppStore`: `Subscription` model rewritten to spec fields (`id`, `organisationId`, `status`, `startDate`, `currentPeriodEnd`, `endDate`, `testMode`, `plans`); removed guessed `SubscriptionID`/`PlanID`/`items` fields
- `AppStore`: `UsageRecord` model rewritten to spec fields (`usageRecordId`, `subscriptionId`, `quantity`, `recordedAt`, etc.); `UsageRecordPayload` now sends `quantity` and `timestamp` (was `quantity`, `startDate`, `endDate`)
- `Files`: `File` model fields corrected to spec casing (`CreatedDateUtc`/`UpdatedDateUtc`); `User` model added; upload changed to `multipart/form-data` (was a raw body that Xero rejected with 415); `Associations` response shapes fixed from guessed `Items`-wrapper to bare array
- `Assets`: `Asset` model rewritten to spec camelCase fields; `AssetType` and `Settings` models rewritten to spec fields; list responses now read `items` (was `Items`)
- `Projects`: `Project` model rewritten to spec camelCase fields; `Task` and `TimeEntry` models rewritten; `ProjectUser` model rewritten to spec fields (`userId`, `name`, `email`)
- `Finance`: removed `AccountingActivities` module (Xero removed this API from the OpenAPI spec in February 2026); `BankStatementAccounting` response shape fixed; `FinancialStatements` models (`BalanceSheet`, `ProfitAndLoss`, `Cashflow`, `TrialBalance`, `IncomeByContact`) rewritten to spec fields
- `Finance`: `bankStatementAccounting()` now calls `/finance.xro/1.0/BankStatementsPlus/statements` with the documented `BankAccountID`/`FromDate`/`ToDate`/`SummaryOnly` parameters
- `Payroll NZ` and `Payroll UK`:
  - `Timesheets`: revert now calls `RevertToDraft` (was `Revert`, a 404); removed the phantom `update()`; UK gained `delete()`
  - `Employees`: update is now `PUT` (was `POST`); request/response bodies are bare camelCase; `email` replaces `EmailAddress`; removed the non-existent `Status` field
  - `Employees`: removed the phantom `employment()` reader (the API only supports `POST .../Employment` to create, no `GET`)
  - `PayRuns`: request/response bodies are bare camelCase; full schema exposed; added `paymentDate()` builder for create
  - `PayRunCalendars`: response unwraps from camelCase `payRunCalendars`/`payRunCalendar`; full schema exposed
- `Payroll UK`:
  - `Settings`: added the missing `get()` reader for `GET /Settings` and its `accounts` payload.
  - `Employees`: payment methods endpoint is `/PaymentMethods` (plural, was singular)
  - `Employees`: leave types now return `EmployeeLeaveType` (was incorrectly mapped to `LeaveType`)
  - `Settings`: `trackingCategories()` returns the single `trackingCategories` object; `Reimbursement` corrected to `accountID`/`currentRecord`; `statutoryLeaveSummary()` returns a collection of `EmployeeStatutoryLeaveSummary`
  - `Payslips`: unwrap from `paySlips`/`paySlip`; corrected to the real schema; payslip access hits the real `GET /Payslips?PayRunID=` and `GET /Payslips/{id}` endpoints
- `Payroll NZ`:
  - `LeaveTypes`: unwraps from camelCase `leaveTypes`/`leaveType` with the full schema; employee leave types now return `EmployeeLeaveType`; create helpers send bare camelCase payloads.
  - `PayRunCalendars`: added create helpers that send bare camelCase payloads.
  - `Settings`: `GET /Settings` unwraps from camelCase `settings`; `trackingCategories()` moved to its own call; `StatutoryDeduction` corrected to real schema; reimbursements are listed, found, created, and mapped with all spec fields.
- `Payroll AU`:
  - removed the phantom `PayrollCalendars::update()` (only `GET`/`POST` exist)
  - `PayRun::payslips()` now returns embedded `PayslipSummary[]` from the pay run response; added `PayRuns::payslip($id)` for the full `Payslip`; removed phantom `Payslips` collection
  - `Employee::leaveBalances()` and `Employees::leaveBalances($id)` removed (the endpoint does not exist; leave balances are on the `Employee` resource itself)
- `Accounting`: `BankTransfers`, `Currencies`, `ExpenseClaims` (create), `LinkedTransactions`, `PaymentServices`, and `ContactGroups/{id}/Contacts` now send `PUT` (was `POST`, which Xero rejects for these resources)
- Many Accounting, Payroll, and other models gained missing spec fields (`ValidationErrors`, `StatusAttributeString`, `UpdatedDateUTC`, nested sub-models) across 46 models
- `Accounting/Allocation`: removed the `AllocationId` alias; only `AllocationID` is in the spec
- `Payroll AU/Payslip` and `PayslipSummary`: removed `LastEdited`, which is not in the AU payroll spec

## 1.0.0 (2026-03-31)

First public release.

### Added

- Fluent, framework-agnostic SDK for PHP 8.2 to 8.5, no runtime dependencies
- Typed models across all major Xero API families
- OAuth2 authorization URL, token exchange, token refresh, PKCE, custom connections, tenant discovery, disconnect, and webhook verification
- `Accounting`: contacts, invoices, payments, accounts, items, tax rates, tracking categories, currencies, branding themes, organisations, users, credit notes, bank transactions, bank transfers, linked transactions, overpayments, prepayments, batch payments, manual journals, contact groups, expense claims, journals, purchase orders, quotes, receipts, repeating invoices, payment services, reports, attachments, history helpers, PDFs, and invoice reminders
- `Files`: uploads, folders, inbox, associations, object-side lookup, counts, content reads, metadata updates, and deletes
- `Assets`: assets, asset types, settings, and collection search parameters
- `Projects`: projects, users, tasks, time entries, and lifecycle patch helpers
- `Payroll AU`: employees, leave balances, leave applications, pay items, pay runs, payslips, timesheets, payroll calendars, settings, super funds, and super fund products
- `Payroll NZ`: employees, employment, leave, payment method, salary and wages, leave setup, opening balances, leave types, pay run calendars, pay runs, timesheets, settings, and statutory deductions
- `Payroll UK`: employees, leave balances, leave types, leave records, employment, payment methods, pay run calendars, pay runs, payslips, timesheets, settings helpers, and reimbursements
- `Finance`: bank statement accounting, cash validation, and financial statements (balance sheet, cashflow, profit and loss, trial balance, contact revenue, contact expenses)
- `App Store`: subscriptions and usage records
- CI across PHP 8.2, 8.3, 8.4, and 8.5; PHPStan max; 100% test coverage

### Notes

- Granular scopes are covered in code and docs
- Apps created on or after 2026-03-02 should use granular scopes
- All apps must migrate off broad scopes by September 2027
- `Accounting > Employees` is deprecated by Xero; use the Payroll API for employee management
