# ADR-006: Schema-Driven Academy Pages

- **Context**: The mobile app's Academy info sections share common CRUD, visibility, and ordering behaviour with varying item fields.
- **Decision**: Define each section via `AcademySectionDefinition` and `ItemSchema` PHP classes rather than creating 16 separate tables and controllers.
- **Consequences**: Uniform persistence (`academy_sections` + `academy_items` JSON `data`), quick addition of new sections, and consistent validation.
