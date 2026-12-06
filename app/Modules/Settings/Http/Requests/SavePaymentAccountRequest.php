<?php

declare(strict_types=1);

namespace App\Modules\Settings\Http\Requests;

use App\Modules\Billing\Enums\PaymentAccountType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class SavePaymentAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'type' => ['required', Rule::enum(PaymentAccountType::class)],
            'provider_label' => ['required', 'string', 'max:120'],
            'account_name' => ['required', 'string', 'max:150'],
            'account_identifier' => ['required', 'string', 'max:150'],
            'instructions_ar' => ['nullable', 'string', 'max:1000'],
            'instructions_en' => ['nullable', 'string', 'max:1000'],
            'qr_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'show_in_app' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $type = PaymentAccountType::tryFrom($this->string('type')->toString());
                $id = trim($this->string('account_identifier')->toString());
                if ($type === null || $id === '') {
                    return;
                }

                $valid = match ($type) {
                    PaymentAccountType::Wallet => preg_match('/^01[0125]\d{8}$/', $id) === 1,
                    PaymentAccountType::Instapay => preg_match('/^([a-zA-Z0-9._-]+@[a-zA-Z0-9.-]+|01[0125]\d{8})$/', $id) === 1,
                    PaymentAccountType::BankTransfer => $this->isValidBankIdentifier($id),
                };

                if (! $valid) {
                    $validator->errors()->add('account_identifier', __('settings::messages.errors.invalid_account_identifier'));
                }
            },
        ];
    }

    private function isValidBankIdentifier(string $value): bool
    {
        $compact = strtoupper(str_replace(' ', '', $value));
        if (preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{10,30}$/', $compact) === 1) {
            $rearranged = substr($compact, 4).substr($compact, 0, 4);
            $numeric = '';
            for ($i = 0, $len = strlen($rearranged); $i < $len; $i++) {
                $ch = $rearranged[$i];
                $numeric .= ctype_alpha($ch) ? (string) (ord($ch) - 55) : $ch;
            }
            $mod = 0;
            for ($i = 0, $len = strlen($numeric); $i < $len; $i++) {
                $mod = ($mod * 10 + (int) $numeric[$i]) % 97;
            }

            return $mod === 1;
        }

        return preg_match('/^[0-9A-Za-z-]{6,34}$/', $compact) === 1;
    }
}
