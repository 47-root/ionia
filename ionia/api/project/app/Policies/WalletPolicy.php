<?php

namespace App\Policies;

use App\Models\Wallet;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class WalletPolicy
{

    public function create(User $user)
    {
        return Response::allow();
    }

    public function update(User $user, $wallet_id)
    {
        $wallet = Wallet::where('id', '=', $wallet_id)->first();
        if(!empty($wallet)) {
            if($user->id == $wallet->user_id) {
                return Response::allow();
            }
            return Response::deny();
        }

        return Response::deny();
    }

    public function delete(User $user, $wallet_id)
    {
        $wallet = Wallet::where('id', '=', $wallet_id)->first();
        if(!empty($wallet)) {
            if($user->id == $wallet->user_id) {
                return Response::allow();
            }
            return Response::deny();
        }

        return Response::deny();
    }

    public function list(User $user)
    {
        return Response::allow();
    }

}
