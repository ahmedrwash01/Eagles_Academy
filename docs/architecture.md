# Architecture & Extension Points

## Layering Rules

- **Controllers (`Http/Controllers`)**: Validate via `FormRequest` (`$request->validated()`), call one `Action` (write) or `Query` (read), return a `View`, `RedirectResponse`, or `StreamedResponse`. Controllers never call `DB::` directly.
- **Actions (`Actions/`)**: Single-purpose write operations wrapped in `DB::transaction()` where multi-table invariants apply; never depend on `Request` or `Response`.
- **Queries (`Queries/`)**: Read-only query objects returning DTOs, collections, or paginators.
- **Models (`Models/`)**: Eloquent models with explicit `$fillable`, casts, relationships, and `BelongsToBranch` global scope where branch-owned.

## Module Dependency Rules

Enforced by `tests/Architecture/ModuleDependenciesTest.php` and `tests/Architecture/module-dependencies.php`:
- **Foundation**: `Shared`, `Access`, `Settings`, `Academy`.
- **Core Domain**: `Players`, `Coaches`, `Training`, `Billing`.
- Feature modules may depend on foundation and core domain, and on other feature modules via `Contracts`, `Events`, `Queries`, `Enums`, `DTOs`, `Support`, or documented allowlist entries.

```mermaid
flowchart LR
  Foundation["Foundation (Shared, Access, Settings, Academy)"]
  Core["Core Domain (Players, Coaches, Training, Billing)"]
  Ops["Operations (Attendance, Ratings, Lineup, PrivateBookings)"]
  Commerce["Commerce (Pos, Inventory, Finance)"]
  App["App & Content (Content, Complaints, Trips, Forum, Tournaments, AcademyPages, Banners, Notifications)"]
  Sys["System (Activity, Dashboard, Auth)"]

  Core --> Foundation
  Ops --> Core
  Ops --> Foundation
  Commerce --> Core
  Commerce --> Foundation
  App --> Core
  App --> Foundation
  Sys --> Foundation
```

## Request Lifecycle, i18n & Theming

1. `web` middleware appends `SetLocale`, `EnsureUserIsActive`, `EnsurePasswordChanged`, and `SecurityHeaders`.
2. Protected routes enforce `auth` and `page:<PageKey>` (`EnsurePageAccess`).
3. `SetLocale` applies `ar` (`dir="rtl"`) or `en` (`dir="ltr"`). All Blade templates use logical CSS properties (`ms-`, `me-`, `ps-`, `pe-`, `start-`, `end-`).
4. Design tokens in `resources/css/tokens.css` map `:root` and `[data-theme="dark"]` variables to Tailwind v4 `@theme inline` classes (`bg-surface`, `border-line`, `text-content`, `bg-brand`).

## Extension Points

| Contract | Owning Module | Tag / Interface | Purpose |
|---|---|---|---|
| `ContentTab` | `Content` | `content.tabs` | Tabs on `/content` |
| `SaleHandler` | `Pos` | `pos.sale_handlers` | POS item fulfillment & reversal |
| `PlayerDueProvider` | `Pos` | `pos.due_providers` | Pending player dues in POS |
| `ProfileSection` | `Players` | `ProfileSection::class` | Tabs/cards on player profile |
| `ProfileHeaderBadge` | `Players` | `ProfileHeaderBadge::class` | Header badges on player profile |
| `CoachCardMetric` | `Coaches` | `CoachCardMetric::class` | Metric tiles on coach cards (`LinkableCoachCardMetric` optional) |
| `DashboardWidget` | `Dashboard` | `DashboardWidget::class` | Home dashboard widgets |
| `NavBadgeProvider` | `Shared` | `NavBadgeProvider::class` | Sidebar counter badges |
| `PlayerLedgerContributor` | `Billing` | `billing.player_ledger_contributors` | External rows on player ledger |
| `BannerTargetProvider` | `Banners` | `banners.targets` | Deep-link targets for banners & notifications |
| `AcademySectionDefinition` | `AcademyPages` | `AcademySectionDefinition::class` | Schema-driven app sections |
| `AutomaticNotification` | `Notifications` | `notifications.rules` | Event-driven automatic push/inbox rules |
| `AudienceResolver` | `Notifications` | `notifications.audiences` | Recipient audience resolution |
| `ActivityRule` | `Activity` | `activity.rules` | Event-to-activity-entry rules |
| `PushGateway` | `Notifications` | Singleton binding | Push transport (`LogPushGateway` / `FcmPushGateway`) |

### How to Add an Extension

1. **Create class**: Implement the contract interface inside the owning feature module (e.g. `app/Modules/<Module>/Notifications/<Name>Rule.php` with `declare(strict_types=1);` and `final class`).
2. **Tag in ServiceProvider**: Register `$this->app->tag(MyRule::class, '<tag>')` in `<Module>ServiceProvider::register()`.
3. **Translations**: Add AR and EN keys in `app/Modules/<Module>/Resources/lang/{ar,en}/messages.php`.
4. **Tests**: Add unit/feature coverage in `tests/Unit/` or `tests/Feature/` and run `composer check`.
