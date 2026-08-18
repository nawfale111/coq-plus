# Private File and Download Convention

Protected PDFs, exports, and attachments must be stored privately. Knowing a
filename or URL must not grant access.

Future download flows must:

- serve files through a Laravel route/controller;
- authorize the download with the same server-side scope as the related screen;
- avoid exposing storage paths directly;
- avoid permanent dependence on the local app filesystem in production;
- keep secrets, backups, database dumps, and generated private files out of the
  git checkout.

Future exports must use the same authorization scope as the screen or report
that produced them.
