# ADR-007: Server-Rendered Blade with Alpine.js

- **Context**: The dashboard is form- and table-heavy with strict RTL/LTR and role-based rendering requirements.
- **Decision**: Render HTML on the server with Blade and use Alpine.js for local interactivity (modals, lineup drag-and-drop, POS cart, live sidebar preview).
- **Consequences**: No separate SPA build/API auth layer needed for admin screens, fast initial page loads, and full server-side authorization.
