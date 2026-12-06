<?php

declare(strict_types=1);

namespace App\Modules\Billing\Actions;

use App\Modules\Billing\Enums\PaymentSource;
use App\Modules\Billing\Enums\PaymentStatus;
use App\Modules\Billing\Events\PaymentProofSubmitted;
use App\Modules\Billing\Models\Payment;
use App\Modules\Billing\Models\PaymentProof;
use App\Modules\Billing\Services\BillingRulesProvider;
use App\Modules\Billing\Support\PaymentStateMachine;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final readonly class SubmitPaymentProof
{
    public function __construct(
        private BillingRulesProvider $rulesProvider,
    ) {}

    public function execute(
        Payment $payment,
        UploadedFile $file,
        string $amountClaimed,
        CarbonInterface $paidOn,
        PaymentSource $source,
        ?string $referenceNumber = null,
        ?string $payerName = null,
        ?string $note = null,
        ?Model $submittedBy = null,
    ): PaymentProof {
        PaymentStateMachine::assertTransition($payment->status, PaymentStatus::UnderReview);

        if ($payment->expires_at !== null && $payment->expires_at->isPast()) {
            throw new DomainException(__('billing::messages.errors.payment_expired'));
        }

        $rules = $this->rulesProvider->get();
        $attempt = $payment->proofs()->count() + 1;
        if ($attempt > $rules->proofMaxAttempts) {
            throw new DomainException(__('billing::messages.errors.proof_attempts_exhausted'));
        }

        $rawBytes = file_get_contents($file->getRealPath());
        if ($rawBytes === false) {
            throw new DomainException(__('billing::messages.errors.invalid_proof_file'));
        }

        $mime = (string) ($file->getMimeType() ?? 'application/octet-stream');
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        if (! in_array($mime, $allowed, true) || $file->getSize() > 5 * 1024 * 1024) {
            throw new DomainException(__('billing::messages.errors.invalid_proof_file'));
        }

        $fileHash = hash('sha256', $rawBytes);
        $stored = $this->storeSanitized($rawBytes, $mime);
        $ref = $referenceNumber !== null && trim($referenceNumber) !== '' ? trim($referenceNumber) : null;

        $duplicateId = $this->findDuplicateProofId($payment, $fileHash, $ref);

        $proof = DB::transaction(function () use ($payment, $attempt, $source, $stored, $fileHash, $mime, $ref, $amountClaimed, $paidOn, $payerName, $note, $submittedBy, $duplicateId): PaymentProof {
            $now = now();
            $proof = PaymentProof::query()->create([
                'payment_id' => $payment->id, 'attempt' => $attempt, 'source' => $source,
                'file_path' => $stored['path'], 'file_hash' => $fileHash, 'mime' => $mime, 'size' => $stored['size'],
                'reference_number' => $ref, 'amount_claimed' => $amountClaimed, 'paid_on' => $paidOn->toDateString(),
                'payer_name' => $payerName !== null && trim($payerName) !== '' ? trim($payerName) : null,
                'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
                'submitted_by_type' => $submittedBy?->getMorphClass(), 'submitted_by_id' => $submittedBy?->getKey(),
                'submitted_at' => $now, 'duplicate_of_proof_id' => $duplicateId,
            ]);
            $payment->forceFill(['status' => PaymentStatus::UnderReview, 'submitted_at' => $now])->save();

            return $proof;
        });

        PaymentProofSubmitted::dispatch($payment->id, $proof->id, $payment->branch_id, $payment->player_id, $source->value);

        return $proof;
    }

    /** @return array{path: string, size: int} */
    private function storeSanitized(string $rawBytes, string $mime): array
    {
        $ext = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'pdf',
        };
        $bytes = $mime === 'application/pdf' ? $rawBytes : $this->reencodeImage($rawBytes, $mime);
        $path = 'payment-proofs/'.Str::random(40).'.'.$ext;
        Storage::disk('private')->put($path, $bytes);

        return ['path' => $path, 'size' => strlen($bytes)];
    }

    private function reencodeImage(string $rawBytes, string $mime): string
    {
        $img = @imagecreatefromstring($rawBytes);
        if ($img === false) {
            return $rawBytes;
        }
        ob_start();
        match ($mime) {
            'image/png' => imagepng($img),
            'image/webp' => function_exists('imagewebp') ? imagewebp($img, null, 85) : imagejpeg($img, null, 85),
            default => imagejpeg($img, null, 85),
        };
        $out = (string) ob_get_clean();
        imagedestroy($img);

        return $out !== '' ? $out : $rawBytes;
    }

    private function findDuplicateProofId(Payment $payment, string $fileHash, ?string $ref): ?int
    {
        $byHash = PaymentProof::query()
            ->where('file_hash', $fileHash)
            ->where('payment_id', '!=', $payment->id)
            ->value('id');
        if ($byHash !== null) {
            return (int) $byHash;
        }

        if ($ref !== null && $payment->payment_account_id !== null) {
            $byRef = PaymentProof::query()
                ->where('reference_number', $ref)
                ->where('payment_id', '!=', $payment->id)
                ->whereHas('payment', static fn ($q) => $q->where('payment_account_id', $payment->payment_account_id))
                ->value('id');

            return $byRef !== null ? (int) $byRef : null;
        }

        return null;
    }
}
