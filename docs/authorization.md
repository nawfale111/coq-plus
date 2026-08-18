# Authorization Architecture

This project uses server-side Laravel authorization as the enforcement boundary.
React and Inertia may hide unavailable actions, but they must never be treated as
authorization controls.

## Roles

Internal user roles are represented by `App\Enums\UserRole`.

- `ADMIN` can access internal administration capabilities.
- `COMMERCIAL` is a non-admin internal role.
- `null` is allowed during the foundation stage and must be denied by privileged
  authorization checks.

The default user factory must not assign an admin role. Tests and seeders should
request `admin()` or `commercial()` explicitly.

## Gates

Use Gates for broad application abilities that are not tied to a specific
domain model. The current broad ability is:

- `admin-only`: allows only users whose role is `ADMIN`.

Routes that expose admin functionality must use `auth` and `can:admin-only`.
Write requests should also authorize in the corresponding Form Request or
controller action so direct endpoint access is still checked close to the write.

## Policies

Use policies when authorization depends on a specific model instance, ownership,
state, or relationship. Do not create placeholder policies before a real model
and rule exist.

Route model binding only resolves a record. It is not authorization. Any route
that accepts an id must still enforce the ability for the authenticated user to
view or mutate that specific model.

## Query Scoping

Every list, search, export, download, and autocomplete endpoint must scope data
on the server before returning it. Filtering in React is presentation only.

For standard clients, the project convention is that access is scoped by
`commercial_id === authenticated_user.id` unless an explicit future server-side
rule says otherwise. Order creation for standard clients should follow this
server-side contract:

1. Resolve the authenticated user.
2. Resolve the target standard client through a query scoped to that user.
3. Validate the submitted order fields.
4. Create the order using server-selected ownership fields.
5. Return only fields authorized for that user.

External clients are a separate access model. Do not merge them into the
standard-client ownership rule; design that flow when the external-client
requirements are known.

## Data Exposure

Inertia props must contain only fields the current user is allowed to know. Do
not pass whole Eloquent models to admin or commercial screens when selected
fields are enough.

Never rely on hidden form fields, route ids, UI state, or disabled buttons to
protect business operations. Controllers, Form Requests, Gates, policies, and
scoped queries must enforce the rule.

Use explicit assignment for privileged fields such as role, activation state,
ownership ids, pricing authority, and financial status. Do not add those fields
to mass-assignment allow lists unless there is a specific reviewed reason.

## Integrity

Use database integrity constraints where Laravel can express them cleanly and
portably. Application validation and authorization still remain required,
because database constraints do not decide whether a user may perform an action.

## Testing Matrix

Authorization tests should cover:

- admin user allowed for admin-only abilities.
- commercial user denied for admin-only abilities.
- null-role user denied for admin-only abilities.
- unauthenticated requests redirected or denied as appropriate.
- inactive authenticated users losing protected access.
- route-id manipulation cannot bypass authorization or change data.
- list/search/export/download queries only return scoped records.
- Inertia responses do not expose secrets or unauthorized fields.
