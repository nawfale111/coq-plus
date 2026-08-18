# Domain Error Convention

Future domain failures should produce safe, understandable messages for the UI
without exposing implementation internals.

Examples include:

- duplicate invoice number;
- overpayment;
- unauthorized ownership;
- invalid state transition;
- finalized document cannot be edited.

Controllers and actions should convert expected domain failures into validation
or conflict-style responses with user-safe text. Do not expose SQLSTATE values,
stack traces, raw exception messages from storage drivers, credentials, tokens,
or internal class names to users.

Do not build a large exception framework before real domain modules exist. Add a
small base domain exception only when multiple implemented flows need the shared
behavior.
