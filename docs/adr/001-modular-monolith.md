# ADR-001: Modular Monolith Under `app/Modules`

- **Context**: A single-team admin dashboard with 26 domain areas needs clear boundaries without microservice deployment overhead.
- **Decision**: Organize each domain as a self-contained module under `app/Modules/<Name>/` auto-discovered by `ModuleServiceProvider`, with boundary enforcement in `tests/Architecture/ModuleDependenciesTest.php`.
- **Consequences**: Fast in-process transactions and shared Eloquent/Blade infrastructure, while keeping modules decoupled via Contracts, Events, and Queries.
