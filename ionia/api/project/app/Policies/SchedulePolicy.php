<?php

namespace App\Policies;

use App\Models\Schedule;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SchedulePolicy
{

    public function create(User $user)
    {
        return Response::allow();
    }

    public function ownership(User $user, $schedule_id)
    {
        $schedule = Schedule::find($schedule_id);
        if(!empty($schedule)) {
            if($user->id == $schedule->user_id) {
                return Response::allow();
            }
            return Response::deny();
        }

        return Response::deny();
    }

}
