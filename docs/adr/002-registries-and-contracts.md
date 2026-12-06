# ADR-002: Registries and Tagged Contracts

- **Context**: Cross-cutting surfaces (Home widgets, Sidebar badges, POS sale handlers, Player profile sections, Notification rules, Activity rules) span many modules.
- **Decision**: Define interfaces under `Contracts/` and collect implementations via Laravel container tags (`$app->tag(..., 'tag')`) resolved into Registry singletons.
- **Consequences**: Adding a new widget, badge, sale handler, or rule requires zero edits to core orchestrators.
