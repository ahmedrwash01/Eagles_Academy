<?php

declare(strict_types=1);

namespace App\Modules\Shared\Database\Seeders;

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Billing\Enums\PaymentMethod;
use App\Modules\Billing\Enums\PaymentPurpose;
use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Models\Payment;
use App\Modules\Finance\Enums\CashboxEntryKind;
use App\Modules\Finance\Enums\PaidFrom;
use App\Modules\Finance\Models\CashboxCount;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\ExpenseCategory;
use App\Modules\Finance\Services\CashboxLedger;
use Illuminate\Support\Carbon;

final class DemoFinanceSeeder
{
    public function seed(Branch $branch, User $owner): void
    {
        if (Expense::withoutBranchScope()->where('branch_id', $branch->id)->exists()) {
            return;
        }

        $rent = ExpenseCategory::query()->firstOrCreate(['name_en' => 'Pitch Rent'], ['name_ar' => 'إيجار الملاعب']);
        $salaries = ExpenseCategory::query()->firstOrCreate(['name_en' => 'Coach Salaries'], ['name_ar' => 'رواتب المدربين']);
        $tools = ExpenseCategory::query()->firstOrCreate(['name_en' => 'Kits & Equipment'], ['name_ar' => 'أطقم ومعدات']);
        $transport = ExpenseCategory::query()->firstOrCreate(['name_en' => 'Transport'], ['name_ar' => 'نقل ومواصلات']);
        $utils = ExpenseCategory::query()->firstOrCreate(['name_en' => 'Utilities & Maintenance'], ['name_ar' => 'مرافق وصيانة']);
        ExpenseCategory::query()->firstOrCreate(['name_en' => 'Clothing for sale'], ['name_ar' => 'ملابس للبيع']);

        $now = now();
        $monthlyTargets = [5 => [89000, 41000], 4 => [117000, 48000], 3 => [132000, 52000], 2 => [148000, 58000], 1 => [161000, 61000]];
        foreach ($monthlyTargets as $monthsAgo => [$revenue, $expense]) {
            $monthDate = $now->copy()->subMonthsNoOverflow($monthsAgo)->startOfMonth()->addDays(min(10, $now->day - 1));
            $this->seedMonthRevenue($branch, $owner, $monthDate, $revenue);
            Expense::withoutBranchScope()->create([
                'branch_id' => $branch->id, 'expense_category_id' => $rent->id, 'amount' => number_format($expense, 2, '.', ''),
                'spent_on' => $monthDate->toDateString(), 'description' => 'مصروفات التشغيل الشهرية', 'paid_from' => PaidFrom::Account, 'recorded_by' => $owner->id,
            ]);
        }

        $this->seedMonthRevenue($branch, $owner, $now->copy()->startOfMonth()->addDay(), 145000);

        $currExpenses = [
            [$rent->id, '28000.00', 'إيجار الملاعب الشهري', PaidFrom::Account],
            [$salaries->id, '24000.00', 'رواتب ومكافآت المدربين', PaidFrom::Account],
            [$tools->id, '6450.00', 'أدوات تدريب وكرات قدم', PaidFrom::Cashbox],
            [$transport->id, '4300.00', 'انتقالات المباريات الودية', PaidFrom::Cashbox],
            [$utils->id, '1200.00', 'فاتورة الكهرباء والمياه', PaidFrom::Account],
        ];
        foreach ($currExpenses as [$catId, $amt, $desc, $from]) {
            Expense::withoutBranchScope()->create([
                'branch_id' => $branch->id, 'expense_category_id' => $catId, 'amount' => $amt,
                'spent_on' => $now->toDateString(), 'description' => $desc, 'paid_from' => $from, 'recorded_by' => $owner->id,
            ]);
        }

        $cashbox = app(CashboxLedger::class);
        $cashbox->record(CashboxEntryKind::CashPayment, '48950.00', null, 'رصيد تحصيل نقدي', $owner->id, $now->copy()->subHours(4), $branch->id);
        $cashbox->record(CashboxEntryKind::Expense, '-10750.00', null, 'مصروفات نقدية', $owner->id, $now->copy()->subHours(2), $branch->id);
        $balance = $cashbox->balance($branch->id);
        CashboxCount::withoutBranchScope()->create([
            'branch_id' => $branch->id, 'counted_amount' => $balance, 'expected_balance' => $balance,
            'difference' => '0.00', 'note' => 'جرد منتصف اليوم', 'counted_by' => $owner->id, 'counted_at' => $now->copy()->subHour(),
        ]);
    }

    private function seedMonthRevenue(Branch $branch, User $owner, Carbon $date, int $revenue): void
    {
        Payment::withoutBranchScope()->create([
            'branch_id' => $branch->id, 'purpose' => PaymentPurpose::Subscription, 'amount' => number_format($revenue, 2, '.', ''),
            'method' => PaymentMethod::Card, 'status' => PaymentStatus::Confirmed, 'source' => PaymentSource::App,
            'paid_at' => $date, 'confirmed_by' => $owner->id,
        ]);
    }
}
