<?php

namespace App\Policies;

use App\Models\Schedule;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class MainPolicy
{
    public function userexists(User $user)
    {
        if ($user) {
            return Response::allow();
        }
        return Response::allow();
    }

}