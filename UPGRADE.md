# Upgrade Guide

## 6.0.0

### Accounting

- `BudgetBalance::getUnitAmount()`, `setUnitAmount()`, `getNotes()`, and `setNotes()` have been removed. Use `getPeriod()` and `getAmount()`.
- `scopes()->granular` returns different values. If you build your authorization URL from it, ask users to connect again so the new scopes are granted.
- For reports, `accounting.reports.read` moved from `granular` to `broad`. `granular` now lists one scope for each report.
- Receipts and expense claims now return an empty `granular` list. They only work with the broad `accounting.transactions` scope, which apps created on or after 2 March 2026 cannot request.

## 5.0.0

The latest Accounting and Payroll audit removed operations and fields that are
not present in the current Xero OpenAPI schemas. It also corrected several write
requests. Review these changes before updating.

### Accounting

- `Accounting::employees()` and all `Accounting\Employee` classes have been removed. Use the regional Payroll API.
- `Payments::update()` has been removed. Xero supports creating and deleting payments, but not updating them.
- New Accounting records use the collection endpoint. Existing accounts, contacts, invoices, and bank transactions use their ID endpoint.
- `ExpenseClaim\Payload::employee()` now accepts a Xero user ID and sends it as `User.UserID`.
- `Currency::getStatus()` and `setStatus()` have been removed because the currency schema has no status field.
- Invoice reminder settings no longer expose the unsupported `days` field.
- Reports now return typed rows, cells, fields, and attributes instead of untyped arrays.
- Attachment models now include the metadata returned by each endpoint. Upload helpers use `save()` for create and `update()` for replacement.

### Assets

- `assets()->get()` and `paginate()` now require `status()` first. Valid values are `Draft`, `Registered`, and `Disposed`; casing is normalized by the SDK.

### Payroll AU

- `LeaveApplication::getStatus()`, `setStatus()`, and `status()` have been removed because the AU leave application schema has no status field.
- Employee create and update requests can now include the full nested address, payroll calendar, earnings rate, tax declaration, bank account, pay template, opening balance, and super membership fields.
- AU `Timesheets` now uses Payroll API 2.0. List filters use `filter()`, `status()`, `startDate()`, `endDate()`, and `sort()` with V2 camelCase names and values.
- AU timesheet models now use V2 camelCase fields, including `payrollCalendarID`, `totalHours`, and typed `TimesheetLine` values. Legacy PascalCase fields, array-valued `Hours`, validation errors, `where()`, `modifiedSince()`, and `orderBy()` have been removed.
- Whole-timesheet updates are no longer available. Remove `Timesheets::update()` and `Timesheet::save()` calls. Create timesheets with `timesheets()->create()->...->save()`, then edit content through `createLine()`, `updateLine()`, and `deleteLine()`. Use `approve()`, `revert()`, and `delete()` for supported timesheet actions.

### Payroll NZ

- Employee leave requests use `description()` instead of the unsupported `title()` field.
- Payment methods now use `bankAccount()` with account name, number, and sort code.
- Leave setup, employment, opening balances, salary and wages, working patterns, pay runs, and settings expose the fields required by their current schemas.

### Payroll UK

- `PayRuns::create()` and `PayRun\Payload` have been removed. The UK API exposes pay runs as read-only.
- Employee leave requests use `description()` and `periods()` instead of `title()`.
- Payslip line arrays now contain typed models. Use their getters instead of reading raw arrays.
- `Payslips::get()` accepts an optional page number.
- `Timesheets` supports `filter()`, `startDate()`, `endDate()`, and `sort()`.
- `Settings::statutoryLeaveSummary()` accepts an optional `activeOnly` flag.
- Payroll settings accounts are `Settings\Account` models rather than generic models.

## 4.0.0

### Generic concerns and contracts

Generic concerns and contracts moved out of `Sujip\Xero\Support` into top-level namespaces:

- `Sujip\Xero\Support\Concerns\*` is now `Sujip\Xero\Concerns\*`
- `Sujip\Xero\Support\Contracts\*` is now `Sujip\Xero\Contracts\*`

Update imports if your application referenced these internal extension points directly.

### Documentation paths

Usage guides now live under `docs/guides/`, and generated reference pages live under `docs/reference/`. Update direct documentation links if needed.

### Invoice, credit note, and AU payroll request changes

Invoice requests now include non-null `SubTotal`, `TotalTax`, and `Total` values.
When saving a previously fetched invoice, those totals are sent back to Xero.
Clear them with their setters if Xero should calculate fresh totals after line
item changes. Invoice rounding requires Xero to enable the feature for the
organisation; see [invoice totals](docs/guides/accounting.md#invoice-totals-and-backorders).

Credit note requests now include a non-null `SentToContact` value. Saving a
fetched credit note preserves that flag. Set it to `null` to omit it.

AU Pay Items now reads the API's `PayItems` object correctly. `get()` still
returns a collection, with the object as its first item. Its four nested lists
contain the earnings rates, deductions, leave types, and reimbursements. Update
test fixtures that wrapped `PayItems` in a list. `modifiedSince()` now sends the
timestamp as a header, as required by the API.

## Upgrading to 3.0

This release fixes endpoints, request bodies, and response shapes that did not match the official Xero OpenAPI specs. Most affected calls previously 404'd, returned no data, or sent a payload Xero ignores. These are bug fixes, but the corrected method signatures and serialized payloads are breaking changes for any code relying on the old (incorrect) behaviour.

### AppStore

- All `appStore()->subscriptions()` calls now target `https://api.xero.com/appstore/2.0/...`. Previously every call went to `https://api.xero.com/subscriptions/...` and returned 404. No migration is needed beyond the calls now working.

### Finance

- `finance()->bankStatementAccounting()` now calls `/finance.xro/1.0/BankStatementsPlus/statements`. The query parameters are now `BankAccountID`, `FromDate`, `ToDate` (required) and `SummaryOnly` (optional). `balanceDate`/`asAtSystemDate` are no longer accepted. The response is read from the `statements` key.
- `finance()->accountingActivities()` has been removed. Xero removed this API from their OpenAPI spec in February 2026. Delete any calls to this method.

### Payroll NZ and Payroll UK: Timesheets

- `Timesheets::revert($id)` now calls `RevertToDraft` (was `Revert`, which 404'd).
- `Timesheets::update()` has been **removed**: there is no update endpoint. Manage timesheet contents via the `Lines` sub-resource instead.
- UK `Timesheets` gained `delete($id)` for `DELETE /Timesheets/{id}`.
- Request bodies are now bare camelCase objects (previously wrapped in a PascalCase `Timesheet` key). Responses unwrap from `timesheets`/`timesheet`.
- Model fields are now camelCase: `timesheetID`, `payrollCalendarID`, `employeeID`, `startDate`, `endDate`, `status`, plus new `totalHours` and `updatedDateUTC`. The `status` filter/enum values keep their Xero PascalCase casing (e.g. `Draft`, `Approved`).

### Payroll NZ and Payroll UK: Employees

- `Employees::update($id)` now sends `PUT` (was `POST`).
- Request and response bodies are bare camelCase objects (previously wrapped in a PascalCase `Employee` key).
- `email` replaces `EmailAddress` on the `Employee` model.
- The `Status` field has been removed; it does not exist on the NZ/UK `Employee` schema.
- `Employee::employment()` / `Employees::employment($id)` have been **removed**: the API only supports `POST .../Employment` (create), there is no `GET`. `createEmployment()` is unaffected.

### Payroll UK: Employees (additional)

- `Employees::paymentMethod($id)` now calls `/Employees/{id}/PaymentMethods` (plural) and reads the `paymentMethod` wrapper.
- `Employees::leaveTypes($id)` now returns `EmployeeLeaveType` models (`leaveTypeID`, `scheduleOfAccrual`, `hoursAccruedAnnually`, `maximumToAccrue`, `openingBalance`, `rateAccruedHourly`, `scheduleOfAccrualDate`) instead of the old `LeaveType` model, which exposed `name`/`isActive` fields that do not exist on this endpoint. `LeaveTypePayload` now sends a bare camelCase body.

### Payroll NZ: LeaveTypes

- `LeaveTypes::get()`/`find()` unwrap from camelCase `leaveTypes`/`leaveType` and now expose the full schema: `isPaidLeave`, `showOnPayslip`, `updatedDateUTC`, `isActive`, `typeOfUnits`, `typeOfUnitsToAccrue`. The `ActiveOnly` query parameter keeps its spec PascalCase casing.
- `Employees::leaveTypes($id)` now returns `EmployeeLeaveType` models (same shape as the UK equivalent above) instead of `LeaveType`.

### Payroll NZ and Payroll UK: PayRuns

- Request bodies are bare camelCase objects (previously wrapped in a PascalCase `PayRun` key). Responses unwrap from `payRuns`/`payRun`.
- Model fields are camelCase and the full schema is now exposed: `periodStartDate`, `periodEndDate`, `totalCost`, `totalPay`, `payRunType`, `calendarType`, `postedDateTime`. The phantom `Status` alias and PascalCase fallbacks have been removed.
- `Payload` gained `paymentDate()` so `create()` can send the required payment date.
- The `status` filter/enum keeps its Xero PascalCase casing (was previously upper-cased by the SDK).

### Payroll NZ and Payroll UK: PayRunCalendars

- Responses unwrap from camelCase `payRunCalendars`/`payRunCalendar` (was a mix of `PayrollCalendars`/`PayRunCalendars` fallbacks).
- Model fields are camelCase and the full schema is now exposed: `periodEndDate`, `paymentDate`, `updatedDateUTC` were previously missing.

### Payroll NZ: Settings and StatutoryDeductions

- `Settings::get()` unwraps from the camelCase `settings` key; its `accounts` array is read correctly (was reading a PascalCase `Settings/Accounts` shape that does not exist).
- `trackingCategories()` is now its own call to `GET /Settings/TrackingCategories` returning the `trackingCategories` object. It is no longer read from the `/Settings` payload (where it does not exist).
- `StatutoryDeduction` is modelled against the real schema: the identifier is `id` (was the non-existent `statutoryDeductionID`), plus `statutoryDeductionCategory`, `liabilityAccountId`, `currentRecord`. Responses unwrap from `statutoryDeductions`/`statutoryDeduction`.

### Payroll UK: Settings, Reimbursements and statutory leave

- `trackingCategories()` now returns a single `trackingCategories` object (`employeeGroupsTrackingCategoryID`, `timesheetTrackingCategoryID`) from `GET /Settings/trackingCategories`. The old `TrackingCategory` model (which invented `trackingCategoryID`/`name`) has been removed.
- `Reimbursement` unwraps from `reimbursements`/`reimbursement` and exposes `accountID`/`currentRecord` (the non-existent `accountCode` field has been removed). `ReimbursementPayload::create()` sends a bare camelCase body with `name`/`accountID`.
- `statutoryLeaveSummary($id)` now returns a **collection** of `EmployeeStatutoryLeaveSummary` (`statutoryLeaveID`, `employeeID`, `type`, `startDate`, `endDate`, `isEntitled`, `status`) from `GET /StatutoryLeaves/Summary/{id}`. It previously returned a single object reading a non-existent `units` field from a PascalCase `StatutoryLeaveSummary` key.

### Payroll UK: Payslips

- `Payslips` unwrap from camelCase `paySlips`/`paySlip`. The model is corrected to the real schema: `paySlipID`, `employeeID`, `payRunID`, `lastEdited`, `firstName`, `lastName`, and the `total*` money fields. The previous model's `NetPay` and `PaymentDate` fields did not exist on this endpoint and have been removed.

### Payroll AU: PayrollCalendars

- `PayrollCalendars::update()` and the `Payload` PUT-by-id branch have been **removed**. AU `/PayrollCalendars/{id}` only supports `GET`; the collection only supports `GET` (list) and `POST` (create).

### Payroll AU: Payslips

- `PayRun::payslips()` no longer makes an HTTP call. It now returns the `PayslipSummary[]` embedded directly in the pay run response (fields: `employeeID`, `payslipID`, `firstName`, `lastName`, `lastEdited`, `wages`, `deductions`, `tax`, `super`, `reimbursements`, `netPay`, `updatedDateUTC`).
- New `PayRuns::payslip($payslipId)` calls `GET /Payslip/{id}` and returns the full `Payslip` model with all line-item collections (`earningsLines`, `leaveEarningsLines`, `timesheetEarningsLines`, `deductionLines`, `leaveAccrualLines`, `reimbursementLines`, `superannuationLines`, `taxLines`).
- The old `PayRuns::payslips($payRunId)` collection (which called the non-existent `/PayRuns/{id}/Payslips(/{id})` endpoints) has been **removed**.
- `Employee::leaveBalances()` and `Employees::leaveBalances($id)` have been **removed**: `/Employees/{id}/LeaveBalances` does not exist. Leave balances are embedded on the `Employee` resource itself.

### Accounting: Allocation

- `Allocation` no longer accepts `AllocationId` (lowercase `d`) from response payloads. The spec declares `AllocationID`. If your code reads `getAllocationID()` after a delete call, no change is needed. The getter is unchanged; only the response key alias is removed.

### Payroll AU: Payslip and PayslipSummary

- `getLastEdited()` and `setLastEdited()` have been **removed** from both `Payslip` and `PayslipSummary`. `LastEdited` is not in the AU payroll spec. Use `getUpdatedDateUTC()` instead.

### Accounting: create verbs

- `BankTransfers`, `Currencies`, `ExpenseClaims` (create only), `LinkedTransactions`, `PaymentServices`, and `ContactGroups::contacts($id)->save()` (assigning contacts to a group) now send `PUT` to the collection endpoint instead of `POST`. `ExpenseClaims` update remains `POST /ExpenseClaims/{id}`.

## Upgrading to 2.0

Version `2.0` keeps the fluent SDK style but includes a few intentional breaking changes.

## Type renames

Update these imports and type references:

- `Sujip\Xero\Support\Contracts\SerializesForRequest`
  - is now `Sujip\Xero\Support\Contracts\SerializesRequest`
- `Sujip\Xero\Support\PaginatedResult`
  - is now `Sujip\Xero\Support\PaginatedCollection`

## Projects payload changes

Projects request payloads now follow the official Xero Projects schema.

### Project create/update

Projects now use documented request keys:

- `name`
- `contactId`
- `estimateAmount`
- `deadlineUtc`

### Task create/update

Tasks now use documented request keys:

- `name`
- `chargeType`
- `estimateMinutes`
- `rate`

`rate` is now serialized as the documented amount-object shape.

### Time entry create/update

Time entries now use documented request keys:

- `taskId`
- `userId`
- `dateUtc`
- `duration`
- `description`

## What stays the same

Normal fluent SDK usage is intended to remain stable.

Examples:

- `$xero->accounting()->contacts()->get()`
- `$xero->accounting()->invoices()->create()->using(...)->save()`
- `$xero->projects()->tasks('project-id')->create()->name(...)->save()`

Most applications should only need to update:

- direct imports of the renamed support types
- any code that depended on the old serialized Projects payload arrays

## Source

Projects payload decisions in this release follow the official Xero OpenAPI source:

- `https://github.com/XeroAPI/Xero-OpenAPI/blob/master/xero-projects.yaml`
