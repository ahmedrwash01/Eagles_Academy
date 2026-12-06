<?php

declare(strict_types=1);

namespace App\Modules\Billing\Models;

use App\Modules\Access\Models\User;
use App\Modules\Billing\Enums\PaymentProofDecision;
use App\Modules\Billing\Enums\PaymentSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $payment_id
 * @property int $attempt
 * @property PaymentSource $source
 * @property string $file_path
 * @property string $file_hash
 * @property string $mime
 * @property int $size
 * @property string|null $reference_number
 * @property string $amount_claimed
 * @property Carbon $paid_on
 * @property string|null $payer_name
 * @property string|null $note
 * @property string|null $submitted_by_type
 * @property int|null $submitted_by_id
 * @property Carbon $submitted_at
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property PaymentProofDecision|null $decision
 * @property string|null $rejection_reason
 * @property bool $verified_in_account
 * @property string|null $statement_reference
 * @property int|null $duplicate_of_proof_id
 * @property string|null $duplicate_override_reason
 */
final class PaymentProof extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'payment_id',
        'attempt',
        'source',
        'file_path',
        'file_hash',
        'mime',
        'size',
        'reference_number',
        'amount_claimed',
        'paid_on',
        'payer_name',
        'note',
        'submitted_by_type',
        'submitted_by_id',
        'submitted_at',
        'reviewed_by',
        'reviewed_at',
        'decision',
        'rejection_reason',
        'verified_in_account',
        'statement_reference',
        'duplicate_of_proof_id',
        'duplicate_override_reason',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'attempt' => 'integer',
            'source' => PaymentSource::class,
            'size' => 'integer',
            'amount_claimed' => 'decimal:2',
            'paid_on' => 'date',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'decision' => PaymentProofDecision::class,
            'verified_in_account' => 'boolean',
        ];
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** @return BelongsTo<self, $this> */
    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'duplicate_of_proof_id');
    }

    /** @return MorphTo<Model, $this> */
    public function submitter(): MorphTo
    {
        return $this->morphTo('submitted_by');
    }
}
