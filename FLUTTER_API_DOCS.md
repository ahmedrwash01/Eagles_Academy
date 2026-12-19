# Eagles Academy Mobile API v1 — Flutter Integration Guide

> **Base URL (Production):** `https://eagles.ofoq-tech.net/api/v1`  
> **Base URL (Local):** `http://127.0.0.1:8000/api/v1`  
> **Auth:** Laravel Sanctum (`Authorization: Bearer <token>`)

---

## 1. Global Headers & Conventions

### Required / Recommended Headers
| Header | Value | Notes |
| --- | --- | --- |
| `Accept` | `application/json` | Required on all requests |
| `Accept-Language` | `ar` or `en` | Controls localized text, labels, and validation messages |
| `Content-Type` | `application/json` | For JSON bodies (`multipart/form-data` for file uploads) |
| `Authorization` | `Bearer {token}` | Required on all protected endpoints |

### Standard Error Responses
- **401 Unauthenticated:** `{"message": "Unauthenticated."}`
- **403 Forbidden:** `{"message": "..."}`
- **404 Not Found:** `{"message": "Not found."}`
- **422 Validation Error:**
  ```json
  {
    "message": "The given data was invalid.",
    "errors": {
      "field_name": ["Error message here."]
    }
  }
  ```
- **429 Too Many Requests:** Rate limit (`10` requests/min on auth & complaints endpoints).

### Idempotency
Endpoints supporting `idempotency_key` (`POST /payments`, `POST /private-bookings`, `POST /academy/complaints`) safely return the cached response on retries if the same `idempotency_key` is sent.

---

## 2. Health & App Config (Public)

### 2.1 Health Check
- **GET** `/health`
- **Response `200 OK`:**
  ```json
  {
    "data": {
      "status": "ok"
    }
  }
  ```

### 2.2 Get App Config
Call on app startup to populate branches, kit sizes, age limits, evaluation criteria IDs, manual payment accounts, and maintenance mode.
- **GET** `/app/config`
- **Response `200 OK`:**
  ```json
  {
    "data": {
      "academy": {
        "name": "أكاديمية النسور لكرة القدم",
        "logo": "https://...",
        "values": []
      },
      "welcome": {
        "image": "https://...",
        "slogan": "..."
      },
      "branches": [
        { "id": "1", "name": "فرع العبور" }
      ],
      "registration": {
        "min_age": 4,
        "max_age": 18,
        "kit_sizes": [8, 10, 11, 12, 14],
        "health_certificate_required": true
      },
      "payment_methods": ["instapay", "vodafone_cash", "bank_transfer", "cash"],
      "manual_payment_accounts": [
        {
          "id": "1",
          "type": "instapay",
          "provider_label": "InstaPay",
          "account_name": "Eagles Football Academy",
          "account_identifier": "eagles.obour@instapay",
          "instructions": "..."
        }
      ],
      "cash_at_academy": true,
      "proof_rules": {},
      "evaluation_criteria": [
        { "id": "1", "name": "المهارات الفنية" },
        { "id": "2", "name": "اللياقة البدنية" }
      ],
      "about_app": "...",
      "min_app_version": "1.0.0",
      "maintenance": {
        "enabled": false,
        "message": ""
      }
    }
  }
  ```

---

## 3. Authentication & Devices

### 3.1 Login (Parent / Player / Coach)
- **POST** `/auth/login` *(throttled: 10/min)*
- **Body (`application/json`):**
  ```json
  {
    "phone": "01012345678",
    "password": "Password123!",
    "role": "parent"
  }
  ```
  - `phone`: Egyptian mobile (`010...`, `011...`, `012...`, `015...`)
  - `role`: `parent` | `player` | `coach`
- **Response `200 OK`:**
  ```json
  {
    "data": {
      "token": "1|plainTextSanctumToken...",
      "user": {
        "id": "1",
        "role": "parent",
        "name": "أحمد محمد",
        "phone": "01012345678",
        "status": "active",
        "players": [
          {
            "id": "1",
            "name": "عمر أحمد",
            "status": "active"
          }
        ]
      }
    }
  }
  ```

### 3.2 Register Parent & First Player
- **POST** `/auth/register` *(throttled: 10/min)*
- **Body (`multipart/form-data`):**
  | Field | Type | Required | Rules / Notes |
  | --- | --- | --- | --- |
  | `parent_name` | text | No | 2–80 chars (defaults to `player_name` if omitted) |
  | `parent_phone` | text | **Yes** | Unique Egyptian mobile |
  | `password` | text | **Yes** | 6–100 chars |
  | `player_name` | text | **Yes** | 3–60 chars |
  | `age` | integer | **Yes** | Between `min_age` and `max_age` from `/app/config` |
  | `kit_size` | integer | **Yes** | Must be one of `kit_sizes` from `/app/config` (e.g. `8, 10, 11, 12, 14`) |
  | `position` | text | **Yes** | `goalkeeper`, `defender`, `midfielder`, `forward` (or `striker`) |
  | `branch` | integer | **Yes** | Active branch ID from `/app/config` |
  | `health_certificate` | file | Conditional | Required if `health_certificate_required` is `true` (`jpg, jpeg, png, webp, pdf`, max 5MB) |
  | `photo` | file | No | `jpg, jpeg, png, webp`, max 5MB |
- **Response `201 Created`:**
  ```json
  {
    "data": {
      "token": "2|...",
      "user": {
        "id": "15",
        "role": "parent",
        "status": "inactive",
        "players": [
          { "id": "61", "name": "عمر أحمد", "status": "pending" }
        ]
      }
    }
  }
  ```

### 3.3 Get Current User
- **GET** `/auth/me` *(Auth required)*
- **Response `200 OK`:** `{"data": { ...user object... }}`

### 3.4 Logout
- **POST** `/auth/logout` *(Auth required)*
- **Body (optional JSON):**
  ```json
  {
    "device_token": "fcm-token-123"
  }
  ```
- **Response `200 OK`:**
  ```json
  {
    "message": "تم تسجيل الخروج بنجاح."
  }
  ```

### 3.5 Forgot Password
- **POST** `/auth/password/forgot` *(throttled: 10/min)*
- **Body:**
  ```json
  {
    "phone": "01012345678"
  }
  ```
- **Response `200 OK`:**
  ```json
  {
    "data": {
      "sent": true,
      "message": "إذا كان رقم الموبايل مسجلاً، فقد تم إرسال كود التحقق."
    }
  }
  ```
  > **Note:** Until an SMS gateway is connected, the verification OTP is fixed to `123456` (valid for 10 minutes after calling `/auth/password/forgot`).

### 3.6 Reset Password
- **POST** `/auth/password/reset` *(throttled: 10/min)*
- **Body:**
  ```json
  {
    "phone": "01012345678",
    "code": "123456",
    "password": "NewPass123!",
    "password_confirmation": "NewPass123!"
  }
  ```
- **Response `200 OK`:**
  ```json
  {
    "data": {
      "reset": true,
      "message": "تم تحديث كلمة المرور بنجاح."
    }
  }
  ```

### 3.7 Register FCM Device Token
- **POST** `/devices` *(Auth required)*
- **Body:**
  ```json
  {
    "token": "fcm-device-token",
    "platform": "android",
    "language": "ar"
  }
  ```
  - `platform`: `android` | `ios`
  - `language`: `ar` | `en` (optional)
- **Response `201 Created`:**
  ```json
  {
    "data": {
      "id": "10",
      "platform": "android",
      "language": "ar"
    }
  }
  ```

### 3.8 Delete FCM Device Token
- **DELETE** `/devices/{token}` *(Auth required)*
- **Response `200 OK`:**
  ```json
  {
    "message": "تم حذف رمز الجهاز بنجاح."
  }
  ```

### 3.9 Delete Account
Deactivates/removes login access for the authenticated account (`parent`, `player`, or `coach`), deletes all Sanctum tokens, and revokes FCM device tokens.
- **DELETE** `/auth/account` *(Auth required)*
- **Response `200 OK`:**
  ```json
  {
    "message": "تم حذف الحساب بنجاح."
  }
  ```

---

## 4. Parent & Players Area *(Auth required)*

### 4.1 Add Another Child Player (Parent only)
- **POST** `/players`
- **Body (`multipart/form-data`):** Same player fields as `/auth/register` (`player_name`, `age`, `kit_size`, `position`, `branch`, `health_certificate`, `photo`).
- **Response `201 Created`:** `{"data": { ...player object... }}`

### 4.2 Player Home Dashboard
- **GET** `/players/{playerId}/home`
- **Response `200 OK`:** Returns player status, next training/match, active subscription summary, latest evaluation highlight, etc.

### 4.3 Player Profile
- **GET** `/players/{playerId}`
- **Response `200 OK`:** Full player profile, team, branch, kit status, health certificate status, and guardian info.

### 4.4 Player Schedule
- **GET** `/players/{playerId}/schedule`
- **Query Params (optional):** `from`, `to`
- **Response `200 OK`:** Upcoming training sessions & matches (fixtures).

### 4.5 Player Attendance
- **GET** `/players/{playerId}/attendance`
- **Response `200 OK`:** Attendance summary & history records.

### 4.6 Player Evaluation
- **GET** `/players/{playerId}/evaluation`
- **Response `200 OK`:** Monthly ratings breakdown by criterion, overall average, and coach notes.

### 4.7 Player Subscriptions & Offers
- **GET** `/players/{playerId}/subscriptions`
- **Response `200 OK`:**
  ```json
  {
    "data": {
      "status": {
        "plan": "monthly",
        "paid": false,
        "due_date": "2026-12-15T00:00:00+02:00",
        "amount": 500
      },
      "subscription_offer": {
        "monthly": 500,
        "quarterly": 1350,
        "perks": ["..."]
      },
      "private_offers": [
        {
          "type": "inside",
          "title": "تدريب خاص",
          "subtitle": "داخل ملاعب الأكاديمية",
          "tiers": [
            { "sessions": 4, "price": 800 }
          ]
        }
      ],
      "history": [
        {
          "id": "12",
          "title": "اشتراك شهري",
          "date": "2026-12-14",
          "method": "instapay",
          "amount": 500,
          "status": "pending"
        }
      ]
    }
  }
  ```

### 4.8 Create Payment
- **POST** `/payments`
- **Body (`application/json`):**
  ```json
  {
    "player_id": 1,
    "kind": "subscription",
    "title": "اشتراك شهري",
    "amount": 500,
    "reference": "monthly",
    "method": "instapay",
    "payment_account_id": 1,
    "idempotency_key": "pay-unique-uuid"
  }
  ```
  - `kind`: `subscription` | `privateTraining` | `trip`
  - `reference`:
    - For `subscription`: plan `code` (`monthly` or `quarterly`)
    - For `privateTraining`: booking ID (e.g. `pb-5` or `5`)
    - For `trip`: trip ID (e.g. `3`)
  - `amount`: Must match the exact server-calculated amount (e.g. `data.subscription_offer.monthly` or `data.status.amount` from `/players/{id}/subscriptions`).
  - `method`: `instapay` | `vodafone_cash` | `bank_transfer` | `cash`
  - `payment_account_id`: Optional (auto-selects first active account for the method if omitted).
- **Response `201 Created`:** Payment object with `id`, `status`, `amount`, etc.

### 4.9 Upload Payment Proof
- **POST** `/payments/{paymentId}/proof`
- **Body (`multipart/form-data`):**
  | Field | Type | Required | Notes |
  | --- | --- | --- | --- |
  | `proof` | file | **Yes** | `jpg, jpeg, png, webp, pdf`, max 5MB |
  | `payment_account_id` | integer | No | Active `payment_accounts.id` |
  | `reference_number` | text | No | Transaction / transfer reference (max 100) |
  | `sender_phone` | text | No | Max 40 |
  | `note` | text | No | Max 500 |
- **Response `201 Created`:**
  ```json
  {
    "data": {
      "payment_id": "12",
      "proof_id": "7",
      "proof_status": "pending_review"
    }
  }
  ```

### 4.10 Create Private Training Booking
- **POST** `/private-bookings` *(Player must be `active`)*
- **Body (`application/json`):**
  ```json
  {
    "player_id": 1,
    "offer": "inside-4",
    "preferred_days": ["sat", "tue"],
    "preferred_time": "18:00",
    "address": "Optional address for outside bookings",
    "notes": "تركيز على التسديد",
    "idempotency_key": "pb-unique-uuid"
  }
  ```
  - `offer`: `inside-{sessions}` or `outside-{sessions}` matching an active tier from `data.private_offers`.
  - `preferred_days`: Array of 3-letter codes: `sat`, `sun`, `mon`, `tue`, `wed`, `thu`, `fri`.
- **Response `201 Created`:**
  ```json
  {
    "data": {
      "id": "pb-5",
      "status": "awaiting_coach",
      "amount": 800
    }
  }
  ```

---

## 5. Academy Content & Complaints

### 5.1 Banners (Public)
- **GET** `/academy/banners`
- **Response `200 OK`:** List of active banners filtered by audience (`parents/players` vs `coaches` if authenticated).
- **POST** `/academy/banners/{id}/click`
- **Response `200 OK`:**
  ```json
  {
    "message": "تم تسجيل نقرة البانر."
  }
  ```

### 5.2 News (Public)
- **GET** `/academy/news`
- **Response `200 OK`:** Published news posts.

### 5.3 Trips (Public)
- **GET** `/academy/trips`
- **Response `200 OK`:** Published trips with `seats_left`, `price`, dates, etc.

### 5.4 Tournaments (Public)
- **GET** `/academy/tournaments`
- **Response `200 OK`:** Competitions, standings, and fixtures.

### 5.5 Submit Complaint *(Auth required, throttled 10/min)*
- **POST** `/academy/complaints`
- **Body (`application/json`):**
  ```json
  {
    "category": "schedule",
    "message": "يرجى تأكيد موعد تمرين يوم الثلاثاء القادم.",
    "idempotency_key": "cmp-unique-uuid"
  }
  ```
  - `category`: `coaching` | `schedule` | `payments` | `facilities` | `other`
  - `message`: 10–2000 chars
- **Response `201 Created`:** Returns created complaint ticket reference & status.

---

## 6. Academy Info Pages (Public)

| Endpoint | Description | Notes |
| --- | --- | --- |
| **GET** `/academy/info/articles/{slug}` | Article/policy page | Slugs: `about_us` (or `about`), `vision_mission`, `goalkeeper_school` (or `goalkeepers`), `faq`, `regulations`, `terms`, `clothing_policy`, `privacy_policy`, `refund_policy` |
| **GET** `/academy/info/achievements` | Academy achievements | `year`, `title`, `team`, `rank` |
| **GET** `/academy/info/first-team` | First team staff & squad | `name`, `staff[]`, `squad[]` |
| **GET** `/academy/info/pitches` | Academy pitches | `name`, `surface`, `size`, `floodlights`, `image` |
| **GET** `/academy/info/programs` | Training programs | `title`, `ages`, `schedule`, `monthly_fee`, `focus[]` |
| **GET** `/academy/info/partners/{kind}` | Partners or Sponsors | `{kind}` accepts `sponsor`, `sponsors`, `partner`, `partners` |
| **GET** `/academy/info/contact` | Contact info & socials | `phones[]`, `whatsapp`, `email`, `address`, `hours`, `socials[]` |
| **GET** `/academy/info/events` | Upcoming published forum events | `id`, `title`, `date`, `place`, `description` |

---

## 7. Notifications *(Auth required)*

### 7.1 List Notifications
- **GET** `/notifications`
- **Response `200 OK`:**
  ```json
  {
    "data": [
      {
        "id": "10",
        "type": "general",
        "title": "أهلاً بكم",
        "body": "...",
        "created_at": "2026-12-15T01:25:00+02:00",
        "read": false,
        "route": "/notifications"
      }
    ]
  }
  ```

### 7.2 Mark Notifications as Read
- **POST** `/notifications/read`
- **Body Option A (Mark all):**
  ```json
  {
    "all": true
  }
  ```
- **Body Option B (Specific IDs):**
  ```json
  {
    "ids": ["10", "11"]
  }
  ```
- **Response `200 OK`:**
  ```json
  {
    "message": "تم تحديد الإشعارات كمقروءة."
  }
  ```

---

## 8. Coach Area *(Auth required — `role: coach`)*

### 8.1 Coach Today Dashboard
- **GET** `/coach/today`
- **Response `200 OK`:** Today's sessions (with `id`, `team`, `pitch`, `starts_at`, `ends_at`, attendance status), upcoming matches (`m-{id}`), and pending evaluations count.

### 8.2 Get Session Roster
- **GET** `/coach/sessions/{sessionId}/roster`
- **Response `200 OK`:** List of active players assigned to this session (`id`, `name`, `jersey_number`, `position`, current attendance status).

### 8.3 Save Session Attendance
Allowed from **30 minutes before session start until the end of the same day** (Cairo time). All players in the session roster must be included.
- **POST** `/coach/sessions/{sessionId}/attendance`
- **Body Option A (`entries`):**
  ```json
  {
    "entries": [
      { "player_id": 60, "status": "present" },
      { "player_id": 61, "status": "absent" }
    ]
  }
  ```
- **Body Option B (`marks`):**
  ```json
  {
    "marks": {
      "60": "present",
      "61": "absent"
    }
  }
  ```
  - Status values: `present` | `absent`
- **Response `200 OK`:**
  ```json
  {
    "message": "تم حفظ الحضور بنجاح."
  }
  ```

### 8.4 Get Pending Evaluations
- **GET** `/coach/evaluations/pending`
- **Response `200 OK`:** Players in the coach's teams not yet evaluated for the current month.

### 8.5 Submit Player Evaluation
- **POST** `/coach/evaluations`
- **Body (`application/json`):**
  ```json
  {
    "player_id": 54,
    "scores": {
      "1": 8,
      "2": 8,
      "3": 9,
      "4": 8
    },
    "note": "أداء ممتاز والتزام عالٍ."
  }
  ```
  - `scores` keys must be the active criterion IDs from `/app/config` (`data.evaluation_criteria`), with integer values `1..10`.
- **Response `201 Created`:**
  ```json
  {
    "data": {
      "id": "12",
      "player_id": "54",
      "overall": 8.3
    }
  }
  ```

### 8.6 Get Match Lineup
- **GET** `/coach/matches/{matchId}/lineup` *(Accepts numeric ID or `m-{id}`)*
- **Response `200 OK`:** Current formation, starters, bench, available squad, and `lineup_status`.

### 8.7 Update Match Lineup
- **PUT** `/coach/matches/{matchId}/lineup`
- **Body (`application/json`):**
  ```json
  {
    "formation": "4-3-3",
    "starters": [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11],
    "bench": [12, 13],
    "published": true
  }
  ```
  - `formation`: Must match an active formation name from the academy's `lineup_formations`.
  - `starters`: Up to 11 player IDs (or `null` for empty slots).
  - `bench`: Optional array of substitute player IDs.
  - `published`: `true` publishes (if allowed by academy settings), `false` saves as draft.
- **Response `200 OK`:** Updated lineup payload.
