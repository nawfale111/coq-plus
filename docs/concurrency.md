# Concurrency and Idempotency Conventions

Critical writes must be protected by database transactions and database
constraints. UI disabling improves ergonomics, but it is not duplicate
submission protection.

## BL and BC Numbering

Future BL and Bon de Charge numbering must:

- run inside a database transaction;
- lock the sequence or state row used for allocation;
- allocate the number exactly once;
- persist the document in the same transaction;
- enforce a database unique constraint on the final identifier.

Never rely on "latest number plus one" without a lock and uniqueness guarantee.

## Payments

Future payment writes must:

- lock the relevant order, balance, or receivable state;
- recalculate remaining amount inside the transaction;
- reject overpayment using server-side totals;
- insert the payment atomically with the balance/state update;
- leave an audit event for important state changes.

## Duplicate Submissions

Future financial and document writes should support idempotency or equivalent
duplicate protection where retrying a request is plausible. The chosen key must
be stored server-side and scoped to the actor and operation.

Database constraints remain required even when idempotency keys exist.
