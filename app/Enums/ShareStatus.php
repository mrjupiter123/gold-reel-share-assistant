<?php

namespace App\Enums;

enum ShareStatus: string
{
    case ToShare = 'to_share';
    case PendingApproval = 'pending_approval';
    case Shared = 'shared';
    case Skipped = 'skipped';

    public function label(): string
    {
        return match ($this) {
            self::ToShare => 'To Share',
            self::PendingApproval => 'Pending Approval',
            self::Shared => 'Shared',
            self::Skipped => 'Skipped',
        };
    }
}
