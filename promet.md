You are continuing the "Eagles Academy" admin dashboard. All ten features are implemented. This is a CHANGE REQUEST (CR-1) that corrects a business
assumption made earlier, not a new feature. Keep every convention already in the codebase: modules under app/Modules, final classes, strict types, thin
controllers, Actions for writes, Queries for reads, one state-machine class per aggregate (illegal transitions throw a domain exception, covered by tests),
RTL-safe logical Tailwind utilities, module-namespaced translations (AR + EN), no file over ~150 lines, Pint + Larastan + Pest passing, no TODOs, no
commented-out code, no comments that repeat the code, no emojis, no mention of AI. No static data; money is decimal.

CR-1: MANUAL PAYMENT ACCOUNTS AND PAYMENT-PROOF REVIEW (replaces the payment gateway assumption)

Business rule. There is no payment gateway. The academy publishes its receiving accounts (InstaPay handles or numbers, e-wallet numbers, a bank account) from the
dashboard. In the mobile app (API comes later) a guardian pays outside the app by transfer, uploads a proof image with the details, and staff approve or
reject the proof in the dashboard; approval marks the item paid and, for a registration, may activate the player. Cash at the academy and the POS keep working.
Online card payments and Fawry are dropped; "card" remains only as a POS terminal method.

Remove everything built on the gateway assumption (grep the whole repository, update tests and docs): PaymentMethod::isInstant(), the Fawry method, reference
generation and its 48 hour expiry, the settings keys auto_activate_after_online_payment and payment_method_card, payment_method_wallet,
payment_method_instapay, payment_method_fawry, payment_method_cash, EnabledPaymentMethods, the "paid electronically" wording, the automatic activation after
online payment branch of ConfirmPayment, and the Settings block "Payment methods in the app".

====================================================================
1. SCHEMA (migrations dated 2026_12_12_...)
====================================================================
Billing module
- payment_accounts: id, branch_id (nullable FK, null means all branches), type (instapay | wallet | bank_transfer), provider_label (for example Vodafone Cash,
  Orange Cash, or the bank name), account_name (holder), account_identifier (InstaPay handle or mobile, wallet mobile, IBAN or account number), extra (nullable
  json: bank branch, swift), instructions_ar, instructions_en (nullable), qr_image_path (nullable, public disk), is_active, show_in_app, sort_order, created_by (FK
  users), timestamps, soft deletes. Enum PaymentAccountType. Model PaymentAccount (BelongsToBranch when set). Factory.
- payment_proofs: id, payment_id (FK, cascade), attempt (unsigned tinyint), source (app | dashboard), file_path (private disk), file_hash (sha256 of the original
  bytes, indexed), mime, size, reference_number (nullable), amount_claimed (decimal), paid_on (date), payer_name (nullable), note (nullable string 500),
  submitted_by_type and submitted_by_id (nullable morph), submitted_at, reviewed_by (nullable FK users), reviewed_at (nullable), decision (nullable: approved |
  rejected), rejection_reason (nullable string 500), verified_in_account (bool), statement_reference (nullable string), duplicate_of_proof_id (nullable FK),
  duplicate_override_reason (nullable string 500), timestamps. Unique (payment_id, attempt). Model PaymentProof.
- payments: add payment_account_id (nullable FK), submitted_at (nullable). Status cases become: pending (cash awaiting confirmation at the academy),
  awaiting_proof, under_review, rejected, confirmed, expired, cancelled, refunded. Drop the old reference column; expires_at now means the proof deadline.
  PaymentMethod becomes: cash, card (POS terminal only), instapay, wallet, bank_transfer. Backfill existing rows (fawry to bank_transfer, pending non-cash to
  awaiting_proof).
- expenses (Finance): replace paid_from (cashbox | bank | wallet) with cashbox | account and add payment_account_id (required when account); backfill bank and
  wallet rows to the first matching account or leave them as cashbox only if none exists, documenting the choice in the migration.
- pos_invoices (Pos): add payment_account_id (nullable FK), required in the action for instapay, wallet and bank_transfer sales.
Settings: remove the keys listed above; add accept_cash_at_academy (true), proof_window_hours (72), proof_max_attempts (3), proof_review_sla_hours (24),
activate_on_registration_approval (true), proof_retention_months (24). Seed defaults.

====================================================================
2. DOMAIN (Billing module)
====================================================================
- PaymentStateMachine (one class, unit tested for every pair): awaiting_proof to under_review (proof submitted); under_review to confirmed (approved) or rejected
  (rejected); rejected to under_review (new proof, while attempts remain and the deadline has not passed); awaiting_proof and rejected to expired (deadline passed);
  pending (cash) to confirmed; any non-confirmed, non-refunded state to cancelled; confirmed to refunded. Every other transition throws.
- InitiatePayment (API-facing, no route yet, also used by staff): creates the payment for a target (subscription period, registration plan, private booking,
  trip registration) with the expected amount snapshot and the chosen payment account (required for instapay, wallet and bank_transfer, must be active and show_in_app
  for source app); status awaiting_proof with expires_at = now + proof_window_hours; cash creates a pending cash payment. Links the payment to its target exactly
  as the existing flows do (subscriptions.payment_id, booking payment_id, trip registration payment_id).
- SubmitPaymentProof (API-facing, and used by staff to attach a screenshot received on WhatsApp, source dashboard): allowed in awaiting_proof and in rejected while
  attempts remain; file jpg, png, webp or pdf up to 5 MB, content validated; image proofs are re-encoded to strip metadata; the sha256 of the original bytes is stored;
  files go to the private disk under payment-proofs/ with random names; sets the payment under_review; computes duplicate flags (same file hash on another proof, or the
  same reference number on the same account); dispatches PaymentProofSubmitted.
- ApprovePaymentProof (staff): payment must be under_review; the reviewer must confirm "verified in the receiving account" and may store the statement reference;
  the claimed amount and the expected amount are compared and a mismatch needs an explicit confirmation that the received amount equals the expected one (otherwise the
  reviewer rejects); a file hash identical to a proof of an already confirmed payment blocks approval for non-owners, and an owner may override with a written
  reason. It delegates to the existing ConfirmPayment (subscription marked paid, first subscription period for a registration, reactivation of billing-suspended
  players, private booking and trip effects stay as they are) and records the decision. For a registration payment and activate_on_registration_approval on, the
  default action "Approve and activate" also calls ActivatePlayer; if activation is refused the payment is still approved and the row shows awaiting activation with
  the reason. Dispatches PaymentProofApproved.
- RejectPaymentProof (staff): reason required from a preset list (unreadable, amount mismatch, wrong account, duplicate, other with text); moves the payment to rejected,
  extends expires_at by proof_window_hours while attempts remain, otherwise cancels it; dispatches PaymentProofRejected.
- CancelPayment (staff or guardian) and the updated billing:expire-payments command (awaiting_proof and rejected past expires_at become expired, dispatching
  PaymentExpired). A new hourly command billing:proof-review-alerts dispatches ProofReviewOverdue for proofs under review longer than proof_review_sla_hours (once
  per proof). A monthly command billing:prune-proofs deletes proof files (keeping the metadata rows) older than proof_retention_months after confirmation.
- PaymentAccountsRepository (read side for the future API): activeForApp(branch) returning localized type, label, account name, identifier, instructions and QR url,
  plus the cash flag and the proof rules (allowed mime types, max size, window hours, remaining attempts).
- Row states (BillingRowState) become: awaiting_proof, under_review, proof_rejected, awaiting_confirmation (cash), awaiting_activation, paid, late, suspended_late,
  frozen, expired, cancelled. Update BillingRowsQuery, SubscriptionStats and the tabs: "Needs action" = under_review, awaiting_confirmation and awaiting_activation.
  Late logic never counts a subscription that has a payment in awaiting_proof, under_review or rejected within its deadline.

====================================================================
3. SCREENS
====================================================================
Subscriptions page (Billing): rows show the new states; the action for under_review is "Review payment"; awaiting_proof rows offer "Attach proof" (staff upload on behalf)
and "Cancel"; cash rows keep "Confirm payment" (with "and activate" for registration). The review panel (server-rendered, ?review=<paymentId>, no JS needed beyond a zoom
toggle): player, guardian phone with the WhatsApp link, item and expected amount, the receiving account (type, label, identifier), the attempts history with decisions,
the proof viewer (image with zoom or an embedded PDF) loaded through an authorized route that sends Cache-Control private, no-store and nosniff, the claimed details
(amount, date, reference, payer), warning banners (amount mismatch, duplicate file, duplicate reference), the verification checkbox, the statement reference field, and
the buttons "Approve and activate" (registrations), "Approve", "Reject" (reason select and note). Stat tile 3 becomes "Awaiting review or activation". The sidebar badge of
Subscriptions becomes late subscriptions plus proofs under review (one query class shared with the tile).
Home dashboard (Feature 2) PendingRegistrations widget: payment badge states become Proof under review, Awaiting payment proof, Cash at the academy, Proof rejected and
Paid, with a "Review payment" link next to Activate and Reject.
Settings page: replace "Payment methods in the app" with "Payment accounts": a list (type icon, label, account name, identifier, status, order) with add, edit, activate,
deactivate and reorder; the form validates the identifier by type (Egyptian mobile for wallet, handle or mobile for InstaPay, IBAN checksum or account number plus bank name
for bank transfer), the optional QR image (jpg, png, webp up to 2 MB, public disk) and instructions in AR and EN; the toggle "Accept cash at the academy"; and the proof rules
fields (window, attempts, review target hours, activate on approval, retention months). At least cash or one active account must remain. Update AppConfigRepository to expose
the accounts and rules and remove the old payment methods output.
POS: for instapay, wallet and bank_transfer the cashier must choose the receiving account (active accounts of the branch); remove Fawry; PendingPaymentSaleHandler settles
pending cash payments only; payments under review are handled in the review panel, never in the POS.
Finance (Feature 8C): the transactions list shows the receiving account label in the method column, expenses paid from an account store payment_account_id, and a new card
"Movements by account" for the selected period lists, per account and for the cashbox, revenue in, expenses out and the net, with an Excel export tab, so staff can reconcile
against the real account statements. Revenue definitions do not change (confirmed payments only).
Notifications (Feature 9D): add rules payment_proof_rejected (guardian, with the reason and a target to resubmit), payment_expired (guardian), proof_review_overdue (staff with the
Subscriptions page in the branch, explicit staff alert), and change the receipt rule to fire on PaymentProofApproved/PaymentConfirmed without duplicates; remove any rule
text that mentions online payment. Activity log (Feature 10): rules for approval and rejection (payment id, reference only).
Private bookings and trips: their payment states now follow the new statuses (a booking cannot be confirmed until its payment is confirmed; a trip registration shows
under review, rejected or expired states in the registrants list).

====================================================================
4. SECURITY AND PRIVACY
====================================================================
Proofs are sensitive financial images: private disk only, never public URLs, always streamed after the page:subscriptions check and branch scope, never logged, throttled
upload endpoints, size and type enforced server-side, metadata stripped, retention command, and a rule that API submissions only accept a payment that belongs to the
authenticated guardian's players. Account identifiers are public by design but changes to accounts and to proof decisions are written to the activity log. Document the
exact-hash limitation of duplicate detection (resized or recompressed copies are not caught) and why reference number checks and the verification checkbox are the primary
controls.

====================================================================
5. DEMO DATA, TESTS, DOCS
====================================================================
Demo: three active payment accounts (InstaPay, an e-wallet, a bank account) with instructions, payments in each state (awaiting proof, two under review with sample images, one
rejected with its history, one expired, one cash pending, confirmed ones), one duplicate-flagged proof, expenses paid from accounts, and the per-account movements. Production
seeder: accounts are not seeded; settings defaults are.
Tests: the state machine matrix; InitiatePayment for each target; SubmitPaymentProof (types, size, deadline, attempts, wrong state, metadata stripping, hash flags, staff upload);
ApprovePaymentProof (verification required, amount mismatch rules, duplicate block and owner override, registration activation with the setting on and off, activation refused,
subscription paid, billing suspension lifted, booking and trip effects); RejectPaymentProof (reasons, deadline extension, attempt exhaustion); the three commands; proof streaming
authorization and headers; POS account requirement; Finance movements by account; accounts CRUD validation per type; AppConfigRepository output; Home widget states; sidebar badge
equals the tile; notification and activity rules; the migration backfill; and every existing test that referenced the removed gateway pieces updated, not deleted. Update the
route authorization test, the smoke tests and the drift guards. Update docs: events, permissions (no change expected), data-model, commands-and-schedule, client-decisions
(including: cash stays, card only at the POS, Fawry dropped, approval requires verification, exact-hash duplicate limits, proof retention) and the privacy notes.

Work in the three stages below, stopping after each with a short report. Keep every gate green (composer check, file-size, translations, frontend checks). At the end print the
changed modules, new routes, new events and rules, new commands and schedules and the gate results.
Stop when CR-1 is complete.
