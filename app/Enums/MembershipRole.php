<?php

namespace App\Enums;

enum MembershipRole: string
{
    case Owner = 'owner';
    case FrontDesk = 'front_desk';
    case Technician = 'technician';

    public function usesBranchGrants(): bool
    {
        return $this !== self::Owner;
    }

    public function canCreateRepairs(): bool
    {
        return in_array($this, [self::Owner, self::FrontDesk], true);
    }
}
