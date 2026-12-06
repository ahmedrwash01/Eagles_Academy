# ADR-003: Decimal Money and Minor-Unit Allocation

- **Context**: Binary floating-point arithmetic introduces rounding drift in invoices, pro-rata discounts, and financial totals.
- **Decision**: Store all monetary amounts as `decimal(12,2)`, perform pro-rata discount splits in integer minor units (`DiscountAllocator`), and format only at display time via `Format::money()`.
- **Consequences**: Exact cent/piastre reconciliation between invoice lines, payments, and cashbox entries.
