<?php

namespace App\Enums;

enum ToolStatus: string
{
    case Active = 'active';
    case Draft = 'draft';
    case Scheduled = 'scheduled';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Draft => 'Draft',
            self::Scheduled => 'Scheduled',
            self::Archived => 'Archived',
        };
    }
}
