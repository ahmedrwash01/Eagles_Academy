# ADR-004: Append-Only Cashbox Ledger

- **Context**: Cash handling across POS shifts, returns, and cash expenses requires an auditable trail.
- **Decision**: Record all cash movements as immutable append-only rows in `cashbox_entries` rather than updating a mutable balance column.
- **Consequences**: Full auditability of cash balance over time; balance checks sum entries inside database transactions.
