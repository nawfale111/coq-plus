# Financial Calculation Conventions

Server-side calculations are authoritative. React may display draft values in
future screens, but client-submitted totals are non-authoritative and must be
recalculated before persistence.

## Precision

- Quantity scale: 3 decimal places.
- Money scale: 2 decimal places.
- Rounding mode: `ROUND_HALF_UP`.

## Current Foundation

Use `App\Support\BusinessMath` for deterministic decimal calculations:

- `roundMoney()` rounds a decimal value to 2 places.
- `roundQuantity()` rounds a decimal value to 3 places.
- `lineNet()` calculates `round2(quantity * unit_price)`.
- `orderTotal()` calculates `round2(sum(line_net_values))`.
- `orderTotalFromLines()` calculates each rounded line net before summing.

The utility accepts decimal strings, integers, and Brick Math numbers. It does
not accept native floats for authoritative calculations.

## Future Order Rule

Future order creation must calculate server-side. Request payloads may include
line inputs, but stored line totals, order totals, payment balances, invoice
totals, KPI totals, and report totals must be derived by backend code using the
confirmed precision and rounding rules.

No remise or majoration calculation exists in the current foundation. Add those
rules only after the business behavior is explicitly confirmed.
