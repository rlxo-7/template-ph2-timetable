<?php

namespace App\Policies;

use App\Models\TimetableEntry;
use App\Models\User;

class TimetableEntryPolicy
{
    public function delete(User $user, TimetableEntry $timetableEntry): bool
    {
        return $user->id == $timetableEntry->user_id;
    }
}