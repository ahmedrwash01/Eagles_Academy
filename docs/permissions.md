# Permissions, Pages & Branch Scoping

## Page Keys (`App\Modules\Access\Enums\PageKey`)

| PageKey | URI | Menu Group |
|---|---|---|
| `home` | `/` | Management |
| `players` | `/players` | Management |
| `coaches` | `/coaches` | Management |
| `schedule` | `/schedule` | Training |
| `private-bookings` | `/private-bookings` | Training |
| `attendance` | `/attendance` | Training |
| `lineup` | `/lineup` | Training |
| `subscriptions` | `/subscriptions` | Finance |
| `pos` | `/pos` | Finance |
| `finance` | `/finance` | Finance |
| `content` | `/content` | App |
| `academy-pages` | `/academy-pages` | App |
| `banners` | `/banners` | App |
| `notifications` | `/notifications` | App |
| `users` | `/users` | System |
| `settings` | `/settings` | System |

## Permission Templates (`App\Modules\Access\Enums\PermissionTemplate`)

- **Reception (`reception`, 7 pages)**: `home`, `players`, `schedule`, `private-bookings`, `subscriptions`, `pos`, `content`.
- **Accountant (`accountant`, 4 pages)**: `home`, `subscriptions`, `pos`, `finance`.
- **Content Manager (`content_manager`, 4 pages)**: `home`, `content`, `academy-pages`, `banners`.
- **Coach (`coach`, 3 pages)**: `schedule`, `attendance`, `lineup`.

## Privilege Rules (`UserPolicyService`)

- **Owner (`is_owner = true`)**: Bypasses `page:<key>` checks via `AccessService`, sees all branches via the topbar branch switcher (`POST /branch/switch`), and cannot be viewed, edited, suspended, or password-reset by non-owners.
- **Last Active Owner Guard**: The system prevents suspending the last active owner.
- **Self-Edit Guard**: Users cannot edit their own granted pages or suspend/reset themselves.
- **Subset Granting**: Non-owners with `users` access can only grant pages they themselves hold, and can never grant `PageKey::Users`.
- **Forced Password Change**: New staff accounts and password resets set `must_change_password = true`; `EnsurePasswordChanged` redirects all routes except `account.password.*`, `auth.logout`, and `shared.locale.switch`.
- **Session Invalidation**: Suspending or resetting a user's password deletes their rows in `sessions` via `InvalidateUserSessions`.

## Branch Scoping

Branch-owned models use `BelongsToBranch` (`BranchScope`), filtering queries to `CurrentBranch::id()`. Cross-branch route model binding returns `404`.

## Owner Rescue Command

```bash
php artisan access:make-owner {username}
```
Promotes an existing user to `is_owner = true`.
