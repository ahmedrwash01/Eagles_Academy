<?php

declare(strict_types=1);

namespace App\Modules\Attendance\DTOs;

final readonly class AttendanceEntryRef
{
    public function __construct(
        public string $type,
        public int $id,
    ) {}

    public static function parse(?string $raw): ?self
    {
        if ($raw === null || ! preg_match('/^(session|fixture)-(\d+)$/', trim($raw), $matches)) {
            return null;
        }

        return new self($matches[1], (int) $matches[2]);
    }

    public function key(): string
    {
        return "{$this->type}-{$this->id}";
    }
}
