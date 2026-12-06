<?php

declare(strict_types=1);

namespace App\Modules\Players\DTOs;

final readonly class PlayerFilters
{
    public const VALID_STATUSES = ['all', 'active', 'pending', 'late', 'kit_pending'];

    public const VALID_KITS = ['all', 'received', 'not_received'];

    public const VALID_SORTS = ['default', 'name', 'age', 'joined_at'];

    public function __construct(
        public string $status = 'all',
        public ?string $search = null,
        public ?int $age = null,
        public ?int $teamId = null,
        public ?int $coachId = null,
        public string $kit = 'all',
        public string $sort = 'default',
        public string $direction = 'desc',
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $status = is_string($data['status'] ?? null) && in_array($data['status'], self::VALID_STATUSES, true)
            ? $data['status']
            : 'all';

        $kit = is_string($data['kit'] ?? null) && in_array($data['kit'], self::VALID_KITS, true)
            ? $data['kit']
            : 'all';

        $sort = is_string($data['sort'] ?? null) && in_array($data['sort'], self::VALID_SORTS, true)
            ? $data['sort']
            : 'default';

        $direction = ($data['direction'] ?? null) === 'asc' ? 'asc' : 'desc';

        $search = is_string($data['search'] ?? null) && trim($data['search']) !== ''
            ? trim($data['search'])
            : null;

        return new self(
            status: $status,
            search: $search,
            age: is_numeric($data['age'] ?? null) ? (int) $data['age'] : null,
            teamId: is_numeric($data['team_id'] ?? null) ? (int) $data['team_id'] : null,
            coachId: is_numeric($data['coach_id'] ?? null) ? (int) $data['coach_id'] : null,
            kit: $kit,
            sort: $sort,
            direction: $direction,
        );
    }

    public function hasActiveSecondaryFilters(): bool
    {
        return $this->search !== null
            || $this->age !== null
            || $this->teamId !== null
            || $this->coachId !== null
            || $this->kit !== 'all';
    }
}
