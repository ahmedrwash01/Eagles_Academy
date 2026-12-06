<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Requests;

use App\Modules\Banners\Enums\AppScreen;
use App\Modules\Banners\Enums\BannerTarget;
use App\Modules\Banners\Services\BannerTargetRegistry;
use App\Modules\Notifications\Enums\NotificationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class SendNotificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'audience_type' => ['required', Rule::in(['all', 'parents', 'players', 'coaches', 'team', 'players_list', 'late_payers'])],
            'team_id' => ['nullable', 'integer', 'required_if:audience_type,team', Rule::exists('teams', 'id')],
            'player_ids' => ['nullable', 'array', 'required_if:audience_type,players_list'],
            'player_ids.*' => ['integer', Rule::exists('players', 'id')],
            'type' => ['required', Rule::enum(NotificationType::class)],
            'title_ar' => ['required', 'string', 'max:100'],
            'title_en' => ['nullable', 'string', 'max:100'],
            'body_ar' => ['required', 'string', 'max:500'],
            'body_en' => ['nullable', 'string', 'max:500'],
            'target_type' => ['required', Rule::enum(BannerTarget::class)],
            'target_id' => ['nullable', 'integer'],
            'target_value' => ['nullable', 'string', 'max:255'],
            'send_mode' => ['required', Rule::in(['now', 'scheduled'])],
            'scheduled_at' => ['nullable', 'date', 'required_if:send_mode,scheduled', 'after:now'],
            'idempotency_token' => ['nullable', 'string', 'max:120'],
        ];
    }

    public function after(BannerTargetRegistry $registry): array
    {
        return [
            function (Validator $validator) use ($registry): void {
                $type = BannerTarget::tryFrom($this->string('target_type')->toString());
                if ($type === null || $type === BannerTarget::None) {
                    return;
                }
                if ($type === BannerTarget::Link) {
                    $url = (string) $this->input('target_value', '');
                    if (! filter_var($url, FILTER_VALIDATE_URL) || ! str_starts_with($url, 'http')) {
                        $validator->errors()->add('target_value', __('banners::messages.errors.invalid_url'));
                    }

                    return;
                }
                if ($type === BannerTarget::AppScreen) {
                    if (AppScreen::tryFrom((string) $this->input('target_value', '')) === null) {
                        $validator->errors()->add('target_value', __('banners::messages.errors.invalid_target'));
                    }

                    return;
                }
                $provider = $registry->find($type);
                $key = $type === BannerTarget::AcademySection ? $this->input('target_value') : $this->input('target_id');
                if ($provider === null || $key === null || ! $provider->exists($key)) {
                    $validator->errors()->add($type === BannerTarget::AcademySection ? 'target_value' : 'target_id', __('banners::messages.errors.invalid_target'));
                }
            },
        ];
    }
}
