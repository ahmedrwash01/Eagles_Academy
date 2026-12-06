<?php

declare(strict_types=1);

use App\Modules\Academy\Models\Branch;
use App\Modules\Access\Models\User;
use App\Modules\Billing\Models\PaymentAccount;
use App\Modules\Finance\Actions\CountCashbox;
use App\Modules\Finance\Actions\CreateExpenseCategory;
use App\Modules\Finance\Actions\DeleteExpense;
use App\Modules\Finance\Actions\DeleteExpenseCategory;
use App\Modules\Finance\Actions\RecordExpense;
use App\Modules\Finance\Actions\UpdateExpense;
use App\Modules\Finance\Actions\UpdateExpenseCategory;
use App\Modules\Finance\DTOs\ExpenseData;
use App\Modules\Finance\Enums\CashboxEntryKind;
use App\Modules\Finance\Enums\PaidFrom;
use App\Modules\Finance\Exceptions\InsufficientCashbox;
use App\Modules\Finance\Models\CashboxEntry;
use App\Modules\Finance\Models\ExpenseCategory;
use App\Modules\Finance\Services\CashboxLedger;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('RecordExpense, UpdateExpense, and DeleteExpense manage cashbox entries, receipts, and validation', function (): void {
    Storage::fake('local');
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $this->actingAs($owner);

    $cat = app(CreateExpenseCategory::class)->execute('إيجار', null);
    $archived = app(CreateExpenseCategory::class)->execute('قديم', 'Old');
    $archived->update(['archived_at' => now()]);

    $ledger = app(CashboxLedger::class);
    $ledger->record(CashboxEntryKind::CashPayment, '500.00', null, null, $owner->id, now(), $branch->id);

    $account = PaymentAccount::factory()->create(['branch_id' => $branch->id, 'created_by' => $owner->id]);
    $rec = app(RecordExpense::class);
    expect(fn () => $rec->execute(new ExpenseData($cat->id, '600.00', CarbonImmutable::today(), 'Too big', PaidFrom::Cashbox), $owner->id))
        ->toThrow(InsufficientCashbox::class);
    expect(fn () => $rec->execute(new ExpenseData($cat->id, '100.00', CarbonImmutable::tomorrow(), 'Future', PaidFrom::Account, $account->id), $owner->id))
        ->toThrow(InvalidArgumentException::class);
    expect(fn () => $rec->execute(new ExpenseData($archived->id, '100.00', CarbonImmutable::today(), 'Archived', PaidFrom::Account, $account->id), $owner->id))
        ->toThrow(InvalidArgumentException::class);

    $f1 = UploadedFile::fake()->image('r1.jpg');
    $expense = $rec->execute(new ExpenseData($cat->id, '200.00', CarbonImmutable::today(), 'Rent', PaidFrom::Cashbox, null, $f1), $owner->id);
    expect($ledger->balance($branch->id))->toBe('300.00')
        ->and(Storage::disk('local')->exists((string) $expense->receipt_path))->toBeTrue();

    $this->get(route('expenses.receipt', $expense))->assertOk();
    $oldPath = (string) $expense->receipt_path;
    $f2 = UploadedFile::fake()->image('r2.png');

    app(UpdateExpense::class)->execute($expense, new ExpenseData($cat->id, '150.00', CarbonImmutable::today(), 'Rent 2', PaidFrom::Account, $account->id, $f2), $owner->id);
    expect($ledger->balance($branch->id))->toBe('500.00')
        ->and(Storage::disk('local')->exists($oldPath))->toBeFalse()
        ->and(Storage::disk('local')->exists((string) $expense->fresh()->receipt_path))->toBeTrue();

    app(UpdateExpense::class)->execute($expense->fresh(), new ExpenseData($cat->id, '100.00', CarbonImmutable::today(), 'Rent 3', PaidFrom::Cashbox), $owner->id);
    expect($ledger->balance($branch->id))->toBe('400.00');

    app(DeleteExpense::class)->execute($expense->fresh(), $owner->id);
    expect($ledger->balance($branch->id))->toBe('500.00')
        ->and($expense->fresh()->trashed())->toBeTrue()
        ->and(CashboxEntry::query()->count())->toBe(5);
});

test('categories archive when used, delete when unused, and CountCashbox adjusts ledger', function (): void {
    $branch = Branch::factory()->create();
    $owner = User::factory()->create(['branch_id' => $branch->id, 'is_owner' => true]);
    $this->actingAs($owner);

    $unused = app(CreateExpenseCategory::class)->execute('غير مستخدم', null);
    app(UpdateExpenseCategory::class)->execute($unused, 'معدل', 'Renamed');
    expect(app(DeleteExpenseCategory::class)->execute($unused))->toBeTrue()
        ->and(ExpenseCategory::query()->find($unused->id))->toBeNull();

    $account = PaymentAccount::factory()->create(['branch_id' => $branch->id, 'created_by' => $owner->id]);
    $used = app(CreateExpenseCategory::class)->execute('مستخدم', 'Used');
    app(RecordExpense::class)->execute(new ExpenseData($used->id, '100.00', CarbonImmutable::today(), 'Item', PaidFrom::Account, $account->id), $owner->id);
    expect(app(DeleteExpenseCategory::class)->execute($used))->toBeFalse()
        ->and($used->fresh()->archived_at)->not->toBeNull();

    $ledger = app(CashboxLedger::class);
    $ledger->record(CashboxEntryKind::CashPayment, '1000.00', null, null, $owner->id, now(), $branch->id);

    expect(fn () => app(CountCashbox::class)->execute('950.00', '', $owner->id))->toThrow(InvalidArgumentException::class);
    $count = app(CountCashbox::class)->execute('950.00', 'Short 50', $owner->id);
    expect($count->difference)->toBe('-50.00')
        ->and($ledger->balance($branch->id))->toBe('950.00')
        ->and($ledger->lastCount($branch->id)?->id)->toBe($count->id);
});
