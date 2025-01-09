<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Policies\WalletPolicy;
use App\Policies\MainPolicy;
use App\Policies\SchedulePolicy;



class AuthServiceProvider extends ServiceProvider
{

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::define('wallet.create', [WalletPolicy::class, 'create']);
        Gate::define('wallet.update', [WalletPolicy::class, 'update']);
        Gate::define('wallet.delete', [WalletPolicy::class, 'delete']);
        Gate::define('wallet.list', [WalletPolicy::class, 'list']);
        Gate::define('schedule.ownership', [SchedulePolicy::class, 'ownership']);
        Gate::define('general.userexists', [MainPolicy::class, 'userexists']);
    }
}