<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\Member;
use App\Models\User;

class DivisionPolicy
{
    public function viewMember(User $user, Member $member): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isPj()
            && $user->canActAsPjNow()
            && (int) $user->division_id === (int) $member->division_id;
    }

    public function viewAttendance(User $user, Attendance $attendance): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isPj()
            && $user->canActAsPjNow()
            && (int) $user->division_id === (int) $attendance->division_id;
    }

    public function recordForDivision(User $user, int $divisionId): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isPj()
            && $user->canActAsPjNow()
            && (int) $user->division_id === $divisionId;
    }
}
