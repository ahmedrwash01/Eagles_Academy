# 04 — Data Model

Suggested relational schema (MySQL/PostgreSQL). Every table has `id`, `created_at`, `updated_at`. Columns ending in `_ar` / `_en` are the two languages of one text (the app API returns one of them according to `Accept-Language`). Money is `decimal(10,2)` in EGP. Times are stored in UTC and shown in Africa/Cairo.

## People & access

| Table | Key columns |
|---|---|
| `branches` | key, name_ar, name_en, active |
| `parents` | name, phone (unique), password_hash, status, preferred_language |
| `players` | parent_id, branch_id, team_id?, name, birth_year/age, position (`goalkeeper`/`defender`/`midfielder`/`forward`), shirt_number?, kit_size, address, photo_path, account_status (`inactive`/`active`/`suspended`), suspended_reason, joined_at, can_login (bool), player_phone?, player_password_hash?, display_order |
| `health_certificates` | player_id, file_path, status (`pending`/`approved`/`rejected`), valid_until, reviewed_by, reviewed_at |
| `coaches` | name, phone (unique, app login), password_hash, title_ar, title_en, status (`on_duty`/`off`/`leave`), photo |
| `admin_users` | name, username (unique), password_hash, job_title, phone, is_owner, can_refund, status, last_login_at |
| `admin_user_permissions` | admin_user_id, page_key (`overview`, `players`, … see `03`) |
| `permission_presets` | name, page_keys (json) |
| `api_tokens` | owner_type (`parent`/`player`/`coach`/`admin`), owner_id, token_hash, expires_at, revoked_at |
| `devices` | owner_type, owner_id, fcm_token, platform, language |
| `audit_log` | admin_user_id, action, entity, entity_id, before (json), after (json), ip |

## Teams, schedule, attendance

| Table | Key columns |
|---|---|
| `teams` | name_ar, name_en, birth_years / min_age / max_age, coach_id, default_pitch_id, active |
| `pitches` | name_ar, name_en, ownership (`owned`/`rented`), size_ar/en, dimensions, surface_ar/en, floodlights, hourly_rent?, photo, public (bool) |
| `sessions` | type (`training`/`match`/`private`), team_id?, private_booking_id?, coach_id, pitch_id?, place_text?, title_ar/en, start_at, duration_minutes, status (`scheduled`/`cancelled`/`done`), repeat_group_id? |
| `session_players` | session_id, player_id (only for private sessions; team sessions use the team) |
| `attendance` | session_id, player_id, status (`present`/`absent`/`excused`), marked_by_type (`coach`/`admin`), marked_by_id, marked_at |
| `matches` | session_id, competition_id?, opponent_ar/en, goals_for?, goals_against? |
| `lineups` | match_id, formation (`4-3-3`/`4-4-2`/`3-5-2`/`4-2-3-1`), starters (json, ordered player ids), bench (json), published, published_at, updated_by_type/id |
| `player_unavailability` | player_id, from, to, reason (`injury`/`suspension`/`other`) |

## Evaluations

| Table | Key columns |
|---|---|
| `evaluation_criteria` | key, name_ar, name_en, sort_order, active |
| `evaluations` | player_id, coach_id, period (first day of month), note, overall (computed avg) |
| `evaluation_scores` | evaluation_id, criterion_key, score (1–10) |
| `evaluation_settings` | deadline_day, visible_on_save, note_visible |

## Subscriptions & payments

| Table | Key columns |
|---|---|
| `prices` | subscription_monthly, subscription_quarterly, perks_ar/en (json) — one row (versioned with `valid_from`) |
| `private_offers` | type (`inside`/`outside`), title_ar/en, subtitle_ar/en, visible |
| `private_offer_tiers` | private_offer_id, sessions, price |
| `subscription_rules` | due_mode, due_day, grace_days, auto_suspend_after_days, sibling_discount_percent, sibling_applies_to, freeze_max_days, freezes_per_season, reminder_days_before (json) |
| `subscription_periods` | player_id, plan (`monthly`/`quarterly`), period_start, period_end, due_date, price, discount, status (`due`/`paid`/`late`/`waived`), paid_payment_id? |
| `subscription_freezes` | player_id, from, to, reason, created_by |
| `payments` | player_id?, parent_id?, kind (`subscription`/`privateTraining`/`trip`/`pos`), reference, title_ar/en, amount, method (`card`/`wallet`/`instapay`/`fawry`/`cash`), channel (`app`/`pos`), status (`pending`/`paid`/`failed`/`refunded`), gateway, gateway_ref, fawry_code?, receipt_no, paid_at, confirmed_by? |
| `gateway_events` | payment_id, raw payload, signature_valid, received_at (webhook log) |

## Private bookings

| Table | Key columns |
|---|---|
| `private_bookings` | player_id, offer_type, sessions_total, price, payment_id?, source (`app`/`pos`), preferred_days (json), preferred_time, address?, notes, coach_id?, status (`awaiting_coach`/`scheduled`/`completed`/`cancelled`) |
| (sessions) | Each scheduled private session is a `sessions` row with `type = private` + `private_booking_id`; `session_players` holds the player |

## POS, inventory, finance

| Table | Key columns |
|---|---|
| `inventory_items` | name_ar/en, category (`kit`/`gear`), price, has_sizes, low_stock_threshold, active |
| `inventory_stock` | item_id, size? , qty |
| `stock_movements` | item_id, size, qty (+/−), reason (`purchase`/`sale`/`refund`/`adjust`), invoice_id?, by |
| `kit_items` | name_ar/en (training kit, match kit, winter jacket…), included_in_subscription (bool) |
| `player_kit` | player_id, kit_item_id, size, received, received_at, handed_by |
| `pos_shifts` | admin_user_id, opened_at, opening_cash, closed_at, expected_cash, counted_cash, difference, note |
| `pos_invoices` | number `INV-YYMM-NNNN`, shift_id, player_id?, walk_in, subtotal, discount_type, discount_amount, discount_reason, total, method, reference, received, change, status (`paid`/`held`/`cancelled`/`refunded`/`partially_refunded`), cashier_id, approved_by? |
| `pos_invoice_lines` | invoice_id, line_type (`subscription`/`private`/`trip`/`item`/`due`), ref, title, size?, qty, unit_price, total, period_start? |
| `refunds` | invoice_id, amount, lines (json), reason, approved_by, method |
| `expense_categories` | name, archived, sort_order — **created by the user** |
| `expenses` | category_id, amount, date, paid_from (`safe`/`bank`/`wallet`), description, receipt_path, created_by |
| `ledger_entries` | date, direction (`in`/`out`), amount, source_type (`payment`/`pos_invoice`/`refund`/`expense`/`banner`/`shift_difference`), source_id, category (income source or expense category), method, by — one row per money movement, the base of all finance stats |
| `safe_counts` | counted, counted_at, by |

## Content

| Table | Key columns |
|---|---|
| `news` | title_ar/en, body_ar/en, tag_ar/en, image, status, publish_at, notify_on_publish, views |
| `competitions` | kind, title_ar/en, subtitle_ar/en, team_id, season, rank_text, points, played, status |
| `trips` | title_ar/en, date, duration_ar/en, details_ar/en, includes_ar/en, program_ar/en (json), price, capacity, image, status |
| `trip_bookings` | trip_id, player_id, payment_id?, status (`pending`/`paid`/`cancelled`) |
| `events` | title_ar/en, date, place_ar/en, description_ar/en, remind_day_before |
| `complaints` | ticket (unique), parent_id, player_id?, category, message, status (`new`/`in_progress`/`closed`), assigned_to? |
| `complaint_replies` | complaint_id, admin_user_id, message, notified_at |
| `banners` | title_ar/en, subtitle_ar/en, tag_ar/en, image, link_type?, link_target?, audience, starts_at, ends_at, advertiser, ad_price, active, sort_order |
| `banner_stats` | banner_id, date, views, clicks |
| `academy_header` | name_ar/en, branch_ar/en, logo, values_ar/en (json) |
| `articles` | slug, title_ar/en, intro_ar/en, image, visible |
| `article_sections` | article_id, heading_ar/en, body_ar/en, bullets_ar/en (json), sort_order |
| `achievements` | year, title_ar/en, team_ar/en, rank? |
| `first_team` | name_ar/en, team_id, hidden_player_ids (json) |
| `staff_members` | name_ar/en, role_ar/en, sort_order |
| `programs` | title_ar/en, ages_ar/en, schedule_ar/en, monthly_fee, focus_ar/en (json), sort_order |
| `partners` | kind, name_ar/en, description_ar/en, since, logo, sort_order |
| `contact_info` | phones (json), whatsapp, email, address_ar/en, lat, lng, hours_ar/en |
| `social_links` | platform, handle, url, sort_order |
| `academy_sections_visibility` | section_key, visible |

## Notifications & settings

| Table | Key columns |
|---|---|
| `notifications` | recipient_type, recipient_id, type, title_ar/en (or resolved at send time in the user's language), body, route, created_at, read_at, campaign_id? |
| `notification_campaigns` | created_by (admin or `system`), audience, filters (json), type, route, title_ar/en, body_ar/en, send_at, sent_at, recipients_count |
| `notification_rules` | key (see `07`), enabled, offsets (json) |
| `settings` | key/value (json): academy toggles, payment methods, app settings (welcome, ages, kit sizes, min version, maintenance, about text) |
