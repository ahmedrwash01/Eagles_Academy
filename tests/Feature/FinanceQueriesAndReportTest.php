<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Enums\PageKey;
use App\Modules\Access\Models\User;
use App\Modules\Access\Models\UserPageAccess;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Dashboard\Widgets\FinanceStatsWidget;
use App\Modules\Finance\DTOs\FinanceRange;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\ExpenseCategory;
use App\Modules\Finance\Queries\ExpensesByCategory;
use App\Modules\Finance\Queries\PeriodTotals;
use App\Modules\Finance\Queries\RevenueBySource;
use App\Modules\Finance\Queries\TransactionsQuery;
use App\Modules\Players\Models\Player;
use Illuminate\Support\Facades\DB;

test('PeriodTotals matches Home FinanceStatsWidget and excludes pending, expired, refunded, deleted, and other branches', function (): void {
    $b1 = Branch::factory()->create();
    $b2 = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $b1->id, 'is_owner' => true]);
    $this->actingAs($owner);

    Payment::factory()->create(['branch_id' => $b1->id, 'purpose' => PaymentPurpose::Subscription, 'amount' => '1000.00', 'status' => PaymentStatus::Confirmed, 'paid_at' => now()]);
    Payment::factory()->create(['branch_id' => $b1->id, 'purpose' => PaymentPurpose::Subscription, 'amount' => '500.00', 'status' => PaymentStatus::Pending, 'paid_at' => now()]);
    Payment::factory()->create(['branch_id' => $b1->id, 'purpose' => PaymentPurpose::Subscription, 'amount' => '500.00', 'status' => PaymentStatus::Expired, 'paid_at' => now()]);
    Payment::factory()->create(['branch_id' => $b1->id, 'purpose' => PaymentPurpose::Subscription, 'amount' => '500.00', 'status' => PaymentStatus::Refunded, 'paid_at' => now()]);
    Payment::factory()->create(['branch_id' => $b2->id, 'purpose' => PaymentPurpose::Subscription, 'amount' => '999.00', 'status' => PaymentStatus::Confirmed, 'paid_at' => now()]);

    $cat = ExpenseCategory::factory()->create(['archived_at' => now()]);
    Expense::factory()->create(['branch_id' => $b1->id, 'expense_category_id' => $cat->id, 'amount' => '250.00', 'spent_on' => now()->toDateString()]);
    $deleted = Expense::factory()->create(['branch_id' => $b1->id, 'expense_category_id' => $cat->id, 'amount' => '400.00', 'spent_on' => now()->toDateString()]);
    $deleted->delete();

    $totals = app(PeriodTotals::class)->forRange(FinanceRange::fromInput('month'));
    expect($totals['revenue'])->toBe(1000.0)
        ->and($totals['expenses'])->toBe(250.0)
        ->and($totals['net'])->toBe(750.0)
        ->and($totals['margin'])->toBe(75.0);

    $widget = app(FinanceStatsWidget::class)->data();
    expect($widget['revenue'])->toContain('1,000')
        ->and($widget['expenses'])->toContain('250');

    expect(app(ExpensesByCategory::class)->forRange(FinanceRange::fromInput('month')))->toHaveCount(1)
        ->and(app(RevenueBySource::class)->forRange(FinanceRange::fromInput('month')))->toHaveCount(5);
});

test('TransactionsQuery uses constant queries and Finance routes enforce access control, report, and export', function (): void {
    $b1 = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $b1->id, 'is_owner' => true]);
    $noFinance = User::factory()->create(['branch_id' => $b1->id, 'is_owner' => false]);
    UserPageAccess::query()->create(['user_id' => $noFinance->id, 'page' => PageKey::Home]);

    $player = Player::factory()->create(['branch_id' => $b1->id]);
    $cat = ExpenseCategory::factory()->create();
    foreach (PaymentPurpose::cases() as $purpose) {
        Payment::factory()->create(['branch_id' => $b1->id, 'player_id' => $player->id, 'purpose' => $purpose, 'method' => PaymentMethod::Cash, 'status' => PaymentStatus::Confirmed, 'paid_at' => now()]);
    }
    Expense::factory()->create(['branch_id' => $b1->id, 'expense_category_id' => $cat->id, 'amount' => '100.00', 'spent_on' => now()->toDateString()]);

    $this->actingAs($noFinance)->get(route('finance.index'))->assertForbidden();
    $this->actingAs($noFinance)->get(route('finance.report'))->assertForbidden();
    $this->actingAs($noFinance)->get(route('finance.export'))->assertForbidden();

    $this->actingAs($owner)->get(route('finance.index'))->assertOk();
    $this->actingAs($owner)->get(route('finance.report', ['range' => 'year']))->assertOk();
    $this->actingAs($owner)->get(route('finance.export'))->assertOk();

    DB::enableQueryLog();
    DB::flushQueryLog();
    $res = app(TransactionsQuery::class)->fetch(FinanceRange::fromInput('month'));
    $qCount = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($res['counts']['all'])->toBe(7)->and($qCount)->toBeLessThanOrEqual(15);
});
