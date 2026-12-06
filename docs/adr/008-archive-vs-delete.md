# ADR-008: Archive vs Delete Policies

- **Context**: Deleting coaches, teams, pitches, rating criteria, or products that already have historical records would break foreign keys or corrupt reports.
- **Decision**: Use soft deletes or `archived_at` timestamps and explicit delete guards when active/historical dependencies exist.
- **Consequences**: Historical attendance, ratings, and financial ledgers remain intact while keeping active dropdowns clean.
