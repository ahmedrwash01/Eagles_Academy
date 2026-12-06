<?php

declare(strict_types=1);

namespace App\Modules\Training\Enums;

enum ScheduleEntryKind: string
{
    case Training = 'training';
    case Goalkeepers = 'goalkeepers';
    case Private = 'private';
    case Match = 'match';

    public static function fromSessionType(SessionType $type): self
    {
        return match ($type) {
            SessionType::Team => self::Training,
            SessionType::Goalkeepers => self::Goalkeepers,
            SessionType::Private => self::Private,
        };
    }

    public function labelKey(): string
    {
        return "training::messages.entry_kinds.{$this->value}";
    }

    public function cardClasses(): string
    {
        return match ($this) {
            self::Training, self::Goalkeepers => 'bg-ink text-on-ink border-ink-line',
            self::Match => 'bg-brand text-on-brand border-transparent',
            self::Private => 'bg-surface text-content border-line-strong',
        };
    }
}
