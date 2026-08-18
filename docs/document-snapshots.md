# Document Snapshot Convention

Finalized documents must preserve the historical values needed to reproduce the
document as it was issued.

Future BL, Bon de Charge, and invoice snapshots should store the values that are
legally or operationally needed for the finalized document, where applicable:

- company name and details;
- client identity and details;
- product description and reference;
- unit;
- quantity;
- unit price;
- line totals and document totals;
- TVA inputs when TVA rules are explicitly confirmed;
- document number;
- document date;
- branding references or rendered document metadata when required.

Changing current product, price, client, system settings, payment state, or
branding configuration must not mutate an already finalized historical document.

Corrections to finalized documents should use cancellation, reversal, or a new
versioned document flow after the business rule is confirmed.
