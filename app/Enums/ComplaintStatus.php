<?php

namespace App\Enums;

enum ComplaintStatus: string
{
    case Sent = 'sent';
    case Verified = 'verified';
    case ActionTaken = 'action_taken';

    public function next(): ?self
    {
        return match ($this) {
            self::Sent => self::Verified,
            self::Verified => self::ActionTaken,
            self::ActionTaken => null,
        };
    }
}
