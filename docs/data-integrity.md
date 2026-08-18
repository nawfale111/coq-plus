# Data Integrity and Deletion Conventions

These rules apply to future Coq Plus business models. They are foundation
conventions only; do not add business tables before their module is designed.

## Database Integrity

- Foreign keys must be explicit when a model belongs to another persisted
  record.
- Unique constraints belong in the database where the value must be globally or
  scope-unique.
- Check constraints, enum columns, or equivalent database-level integrity should
  be used where Laravel can express the rule cleanly and portably.
- Financial and document identifiers must have database uniqueness in addition
  to application validation.
- Ownership fields such as `commercial_id`, creator ids, approver ids, and
  accounting authority fields must not be mass-assignable from arbitrary request
  input.
- Migrations already applied to shared environments must not be edited. Add a
  new migration for every schema change.

## Deletion Rules

Relationship deletion behavior must be deliberately chosen in each migration:

- `restrict` when history or finalized documents depend on the related row.
- `cascade` only for purely dependent child records that have no standalone
  business history.
- `set null` when the historical record can safely outlive the optional
  relationship.

Mutable business entities should use soft deletes when history matters.
Finalized financial or document records should generally be cancelled or
reversed, not destructively deleted.

Never allow orphaned active Bon de Charge relationships. Future BC-related
tables must enforce the required parent/child relationship at the database and
application layers.

Historical snapshots are immutable. Updating a current product, client, price,
setting, or payment state must not rewrite finalized document history.

## Current Schema Review

The current Phase 1 schema contains users, auth/session support, passkeys,
roles, activation status, jobs/cache tables, and audit logs. No Phase 2 business
tables exist yet, and no existing applied migration was changed during this
foundation pass.
